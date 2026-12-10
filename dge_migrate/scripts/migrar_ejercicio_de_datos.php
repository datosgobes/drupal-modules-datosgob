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
 * One-off script to change documentacion nodes to ejercicio_de_datos.
 * Usage:
 *   drush php:script migrar_ejercicio_de_datos.php
 *   drush php:script migrar_ejercicio_de_datos.php -- --nid=123
 *   drush php:script migrar_ejercicio_de_datos.php -- --limit=100
 *   drush php:script migrar_ejercicio_de_datos.php -- --dry-run
 */

require_once __DIR__ . '/migrar_base.php';

$modulePath = \Drupal::service('extension.path.resolver')->getPath('module', 'dge_migrate');
$file_csv = $modulePath . '/scripts/load/load_urls_ejercicio_datos.csv';

$migrator = new DocumentacionMigrator();
$migrator->run([
  'target_bundle' => 'ejercicio_de_datos',
  'tipos' => [342],
  'callback' => function ($node, $nid) use ($file_csv,$migrator) {
    if (file_exists($file_csv)) {
      if (($csv = fopen($file_csv, 'r')) !== FALSE) {

        $titulo = trim($node->getTitle());

        while (($row = fgetcsv($csv, 0, ',')) !== FALSE) {
          if ($titulo == trim($row[1])) {
            $url_github = $row[3];
            $url_codigo = $row[4];
            $url_visu = $row[5];
            
            if ($url_github != '') { $node->set('field_url_github', $url_github); }
            if ($url_codigo != '') { $node->set('field_url_codigo', $url_codigo); }
            if ($url_visu != '') { $node->set('field_url_visualizaciones', $url_visu); }
            $original_changed_times = $migrator->get_changed_times_by_translation($node);
            $node->save();
            $migrator->restore_changed_times($node, $original_changed_times);
            break;
          }
        }
        fclose($csv);
      } else {
        echo sprintf("Error loading file: %s\n", $file_csv);
      }
    }
  }
]);