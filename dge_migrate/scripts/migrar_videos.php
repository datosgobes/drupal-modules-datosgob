<?php
/**
  * Copyright (C) 2026 Entidad Pública Empresarial Red.es
  *
  * This file is part of "dge_migrate (datos.gob.es)".
  *
  * This program is free software: you can redistribute it and/or modify
  * it under the terms of the GNU General Public License as published by
  * the Free Software Foundation, either version 2 of the License, or
  * (at your option) any later version.
  *
  * This program is distributed in the hope that it will be useful,
  * but WITHOUT ANY WARRANTY; without even the implied warranty of
  * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
  * GNU General Public License for more details.
  *
  * You should have received a copy of the GNU General Public License
  * along with this program. If not, see <http://www.gnu.org/licenses/>.
*/
/**
 * One-off script to create videos nodes.
 *
 */
require_once __DIR__ . '/node_base.php';
$langcode = 'es'; // Default langcode
$type = 'video'; // Node type creation
// counters
$processed = 0; $created = 0; $failed = 0; $error = false; $reports = [];

// File from export
$modulePath = \Drupal::service('extension.path.resolver')->getPath('module', 'dge_migrate');
$file_csv = $modulePath . '/scripts/load/load_videos.csv';


// Clear caches before
drupal_flush_all_caches();

$database = \Drupal::database();
$schema = $database->schema();
$term_storage = \Drupal::entityTypeManager()->getStorage('taxonomy_term');


$tipos = DgeNode::getVocabularyTerms('listas_videos');
$sectores = DgeNode::getVocabularyTerms('categorias');
  

if (file_exists($file_csv)) {
    if (($csv = fopen($file_csv, 'r')) !== FALSE) {
        // Skip the first line (header)
        fgets($csv);
        $transaction = $database->startTransaction();
        while (($row = fgetcsv($csv, 0, ',')) !== FALSE) {
            $processed++;
            $titulo = trim($row[0]);
            $descripcion = trim($row[1]);
            $sector = trim($row[2]);
            $tipo = trim($row[3]);
            $imagen = trim($row[4]);
            $imagen_titulo = trim($row[5]);
            $imagen_alt = trim($row[6]);
            $fecha_documento = trim($row[9]);
            $url_contenido = trim($row[10]);
            $titulo_en = trim($row[13]);
            $descripcion_en = trim($row[14]);
            $url_en = trim($row[15]);
            if (DgeNode::nodeExists($titulo, $langcode,$type)) {
              $report = [$titulo, 'Duplicate', 0];
            } else {
                try {
                    // 1. set basic fields
                    $node = new DgeNode($type, $titulo, $langcode);
                    // Set publish date
                    $node->setFechaPublicacionContenido($fecha_documento);
                    // 2. set custom fields
                    // Descripcion
                    $node->setFieldValue('field_descripcion', [ 'value' => nl2br($descripcion), 'format' => 'full_html' ]);
                    // Tipo Lista de Videos
                    $node->setListaVideos($tipo, $tipos);
                    // Sector
                    $node->setSector($sector, $sectores);
                    // Imagen
                    $node->newImageVideo($imagen, $imagen_alt, $imagen_titulo);
                    // Fecha Documento
                    $node->setFechaDocumento($fecha_documento);
                    // Url Contenido
                    $node->set('field_url_video_youtube', $url_contenido);
                    // Add a English translation
                    if (!$node->hasTranslation('en') && $titulo_en != '') {
                    $node->setTranslationVideo('en', $titulo_en, $descripcion_en, $url_en);
                    }
                    $node->set('moderation_state', 'published');
                    $node->save();
                    $node->updateUrlAliasses();
                    $created++;
                    $report = [$node->getTitle(), 'OK', $node->id()];
                } catch (\Throwable $e) {
                    $transaction->rollBack();
                    $failed++; $created = 0;
                    $error = true;
                    $report = [$titulo, 'Error', ''];
                    array_push($reports, $report);
                    \Drupal::logger('dge_migrate')->error('Node creation failed: @msg', ['@msg' => $e->getMessage()]);
                    break;
                }
            }
            array_push($reports, $report);
        }
        foreach ($reports as $report) {
          if ($report[1] == 'OK') {
            echo vsprintf("- Node: %s processed %s with nid: %s\n", $report);
          } elseif ($report[1] == 'Duplicate') {
            echo vsprintf("- Duplicate already exist node with title: %s \n", $report);
          } else {
            echo vsprintf("- Error creating node: %s \n", $report);
          }
        }
        echo sprintf("Resumen: Processed=%d Created=%s Failed=%d\n",
                $processed,
                $created,
                $failed);
        if ($error) {
            \Drupal::logger('dge_migrate')->error('Migration failed. No content has been created.');
        } else {
            \Drupal::logger('dge_migrate')->notice('Migration finished.');
        }
        unset($transaction);
        fclose($csv);
    } else {
        echo sprintf("Error loading file: %s\n", $file_csv);
    }
}

