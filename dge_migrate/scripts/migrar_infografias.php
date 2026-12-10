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
 * One-off script to create infografia nodes.
 *
 */
require_once __DIR__ . '/node_base.php';
$type = 'infografia'; // Node type creation
$langcode = 'es'; // Default langcode
// File from export
$modulePath = \Drupal::service('extension.path.resolver')->getPath('module', 'dge_migrate');
$file_csv = $modulePath . '/scripts/load/load_infografias.csv';
// counters
$processed = 0; $created = 0; $failed = 0; $error = false; $reports = [];

// Clear caches before
drupal_flush_all_caches();

$database = \Drupal::database();
$schema = $database->schema();
$term_storage = \Drupal::entityTypeManager()->getStorage('taxonomy_term');

$tipos = DgeNode::getVocabularyTerms('infografia');
$sectores = DgeNode::getVocabularyTerms('categorias');

/**
 * Get tags field of infografia node.
 */
function getTagsFieldName(string $bundle): ?string {

    $definitions = \Drupal::service('entity_field.manager')
        ->getFieldDefinitions('node', $bundle);

    foreach ($definitions as $field_name => $definition) {

        if ($definition->getType() !== 'entity_reference') {
            continue;
        }

        if ($definition->getSetting('target_type') !== 'taxonomy_term') {
            continue;
        }

        $handler_settings = $definition->getSetting('handler_settings');

        if (
            !empty($handler_settings['target_bundles']) &&
            isset($handler_settings['target_bundles']['tags'])
        ) {
            return $field_name;
        }
    }

    return NULL;
}


function getTagTargetIds(string $etiquetas, $term_storage, string $titulo): array {

    $target_ids = [];

    if (trim($etiquetas) === '') {
        return $target_ids;
    }

    $items = preg_split('/\s*,\s*/u', trim($etiquetas));

    foreach ($items as $item) {

        $tag_name = preg_replace(
            '/\s*\(\d+\)\s*$/u',
            '',
            trim($item)
        );

        if ($tag_name === '') {
            continue;
        }

        $terms = $term_storage->loadByProperties([
            'vid' => 'tags',
            'name' => $tag_name,
        ]);

        if (empty($terms)) {

            \Drupal::logger('dge_migrate')->warning(
                'Tag not found: @tag. Node: @title',
                [
                    '@tag' => $tag_name,
                    '@title' => $titulo,
                ]
            );

            continue;
        }

        $term = reset($terms);

        $target_ids[] = [
            'target_id' => $term->id(),
        ];
    }

    return $target_ids;
}


function getSectorTargetIds(string $sectores_csv, array $sectores, string $titulo): array {

    $target_ids = [];

    if (trim($sectores_csv) === '') {
        return $target_ids;
    }

    $items = preg_split('/\s*,\s*/u', trim($sectores_csv));

    foreach ($items as $item) {

        $sector_name = trim($item);

        if ($sector_name === '') {
            continue;
        }

        $find_sector = array_search($sector_name, $sectores, true);

        if ($find_sector === false) {

            \Drupal::logger('dge_migrate')->warning(
                'Sector Not found or empty: @sector, when creating node: @titulo',
                [
                    '@sector' => $sector_name,
                    '@titulo' => $titulo,
                ]
            );

            continue;
        }

        $target_ids[] = [
            'target_id' => $find_sector,
        ];
    }

    return $target_ids;
}

$tags_field = getTagsFieldName($type);

if (!$tags_field) {
    echo "Error: no tags field found in content type infografia.\n";
    return;
}

echo sprintf("Tags field detected: %s\n", $tags_field);

if (file_exists($file_csv)) {
    if (($csv = fopen($file_csv, 'r')) !== FALSE) {
        fgets($csv);
        $transaction = $database->startTransaction();
        
        while (($row = fgetcsv($csv, 0, ';')) !== FALSE) {
            $processed++;

            $titulo = trim($row[0] ?? '');
            $description = trim($row[1] ?? '');
            $sector = trim($row[2] ?? '');
            $tipo = trim($row[3] ?? '');
            $imagen = trim($row[4] ?? '');
            $imagen_titulo = trim($row[5] ?? '');
            $imagen_alt = trim($row[6] ?? '');
            $fecha_documento = trim($row[7] ?? '');
            $url = trim($row[8] ?? '');
            $contenido_relacionado = trim($row[9] ?? '');
            $etiquetas = trim($row[10] ?? '');
            $titulo_en = trim($row[11] ?? '');
            $descripcion_en = trim($row[12] ?? '');
            $url_en = trim($row[13] ?? '');
            if (DgeNode::nodeExists($titulo, $langcode, $type)) {
              $report = [$titulo, 'Duplicate', 0];
            } else {
              try {
                    // 1. set basic fields
                    $node = new DgeNode($type, $titulo, $langcode);
                    // 2. set custom fields
                    
                    $node->setFieldValue('field_descripcion', [ 'value' => $description, 'format' => 'full_html' ]);
                    
                    $node->setTipo($tipo, $tipos);
                    
                    $sector_target_ids = getSectorTargetIds(
                        $sector,
                        $sectores,
                        $titulo
                    );

                    $node->setFieldValue(
                        'field_bio_sector',
                        $sector_target_ids
                    );
                    
                    $node->setFechaDocumento($fecha_documento);
                    
                    $node->setImage($imagen, $imagen_alt, $imagen_titulo);
                    
                    $node->setUrlContenido($url);
                    
                    $node->setContenidoRelacionado($contenido_relacionado);
                    
                    $tag_target_ids = getTagTargetIds(
                        $etiquetas,
                        $term_storage,
                        $titulo
                    );

                    $node->setFieldValue(
                        $tags_field,
                        $tag_target_ids
                    );

                    // Add English translation
                    if (!empty($titulo_en) && !$node->hasTranslation('en')) {
                      $node->setTranslation('en', $titulo_en, $descripcion_en, $url_en);
                    }
                    $node->set('moderation_state', 'published');
                    $node->save();
                    $node->updateUrlAliasses();
                    $created++;
                    $report = [$node->getTitle(), 'OK', $node->id()];
                } catch (\Throwable $e) {
                    $transaction->rollBack();

                    foreach ($reports as &$item) {
                      if ($item[1] === 'OK') {
                        $item[1] = 'RolledBack';
                      }
                    }
                    unset($item);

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
            if ($report[1] === 'OK') {
              echo vsprintf("- Node: %s processed %s with nid: %s\n", $report);
            }
            elseif ($report[1] === 'RolledBack') {
              echo vsprintf("- Node: %s creation reverted by rollback\n", $report);
            }
            elseif ($report[1] === 'Duplicate') {
              echo vsprintf("- Duplicate already exist node with title: %s\n", $report);
            }
            else {
              echo vsprintf("- Error creating node: %s\n", $report);
            }
        }
        echo sprintf("Resume: Processed=%d Created=%s Failed=%d\n",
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