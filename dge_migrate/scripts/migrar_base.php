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
use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\node\NodeInterface;
/**
 * Base class for migrating nodes type documentacion
 */
class DocumentacionMigrator {

  protected $database;
  protected $schema;
  protected $invalidator;
  protected $logger;

  public function __construct() {
    $this->database = \Drupal::database();
    $this->schema = $this->database->schema();
    $this->invalidator = \Drupal::service('cache_tags.invalidator');
    $this->logger = \Drupal::logger('dge_migrate');
  }

  public function run(array $config) {
    $options = $this->parseOptions();

    // Flush caches before starting
    drupal_flush_all_caches();

    $source_bundle = 'documentacion';
    $target_bundle = $config['target_bundle'];
    $chunk_size = 50;

    $tables = ['node', 'node_field_data'];
    $tables_fields = [
      'node__field_audiencia', 'node__field_autoria', 'node__comment',
      'node__field_contenido_relacionado', 'node__field_descripcion',
      'node__field_etiquetas', 'node__field_fecha_del_documento',
      'node__field_fecha_publicacion_contenid', 'node__field_ficheros_adjuntos',
      'node__field_ficheros_externos_adjuntos', 'node__field_image',
      'node__field_bio_sector', 'node__field_tipo',
      'node__field_titulo_contenido_relaciona', 'node__field_url_video_youtube',
      'node_revision__field_audiencia', 'node_revision__field_autoria',
      'node_revision__comment', 'node_revision__field_contenido_relacionado',
      'node_revision__field_descripcion', 'node_revision__field_etiquetas',
      'node_revision__field_fecha_del_documento', 'node_revision__field_fecha_publicacion_contenid',
      'node_revision__field_ficheros_adjuntos', 'node_revision__field_ficheros_externos_adjuntos',
      'node_revision__field_image', 'node_revision__field_bio_sector',
      'node_revision__field_tipo', 'node_revision__field_titulo_contenido_relaciona',
      'node_revision__field_url_video_youtube'
    ];
    
    $query = \Drupal::entityQuery('node')
      ->accessCheck(FALSE)
      ->condition('type', $source_bundle)
      ->condition('field_tipo', $config['tipos'], 'IN')
      ->sort('nid', 'ASC');

    if (!empty($options['nid'])) {
      $query->condition('nid', (int) $options['nid']);
    }

    if (!empty($options['limit'])) {
      $query->range(0, (int) $options['limit']);
    }

    $nids = array_values($query->execute());
    $summary = [
      'total' => count($nids),
      'processed' => 0,
      'updated' => 0,
      'dry_run' => 0,
      'failed' => 0,
    ];

    echo sprintf(
      "Migracion documentacion -> %s (%s)\n",
      $target_bundle,
      $options['dry-run'] ? 'dry-run' : 'write'
    );

    foreach (array_chunk($nids, $chunk_size) as $chunk) {
      foreach ($chunk as $nid) {
        $summary['processed']++;

        if ($options['dry-run']) {
          $summary['dry_run']++;
          echo sprintf("nid=%d dry-run\n", $nid);
          continue;
        }

        // 1. Migrate Node
        try {
          $transaction = $this->database->startTransaction();

          // Update node type tables
          foreach ($tables as $table) {
            if (!$this->schema->tableExists($table) || !$this->schema->fieldExists($table, 'type')) {
              continue;
            }
            $this->database->update($table)
              ->fields(['type' => $target_bundle])
              ->condition('nid', (int) $nid)
              ->condition('type', $source_bundle)
              ->execute();
          }

          // Update node bundle tables
          foreach ($tables_fields as $table) {
            if (!$this->schema->tableExists($table) || !$this->schema->fieldExists($table, 'bundle')) {
              continue;
            }
            $this->database->update($table)
              ->fields(['bundle' => $target_bundle])
              ->condition('entity_id', (int) $nid)
              ->execute();
          }
          // Invalidate cache tags
          $cache_tags = ['node:' . $nid, 'node_list'];
          $this->invalidator->invalidateTags($cache_tags);
          
          unset($transaction);

          $summary['created']++;
          echo sprintf("nid=%d created\n", $nid);
        } catch (\Throwable $e) {
          $transaction->rollBack();
          $summary['failed']++;
          $this->logger->error('Error 1 migrando nodo @nid: @message', [
            '@nid' => $nid,
            '@message' => $e->getMessage(),
          ]);
          echo sprintf("nid=%d error=%s\n", $nid, $e->getMessage());
        }

        // 2. update node 
        try {
          $node = \Drupal\node\Entity\Node::load($nid);
          $original_changed_times = $this->get_changed_times_by_translation($node);
          // Optional callback for specific logic
          if (isset($config['callback']) && is_callable($config['callback'])) {
            $config['callback']($node, $nid);
          }

          // Update URL aliases via Pathauto
          $languages = $node->getTranslationLanguages();
          foreach ($languages as $id => $language) {
            $translation = $node->getTranslation($language->getId());
            \Drupal::service('pathauto.generator')->updateEntityAlias($translation, 'create', ['force' => true]);
            $this->restore_changed_times( $node, $original_changed_times);
            $path_alias = \Drupal::service('path_alias.manager')->getAliasByPath('/node/' . $nid, $language->getId());
            if ($path_alias) {
              echo sprintf("Updating url aliases =%s \n", $path_alias);
            }
          }
          $summary['updated']++;
          echo sprintf("nid=%d updated\n", $nid);
        } catch (\Throwable $e) {
          $summary['failed']++;
          $this->logger->error('Error 2 actualizando nodo @nid: @message', [
            '@nid' => $nid,
            '@message' => $e->getMessage(),
          ]);
          echo sprintf("nid=%d error=%s\n", $nid, $e->getMessage());
        }
      }
    }

    echo sprintf(
      "Resumen: processed=%d created=%d updated=%d dry_run=%d failed=%d\n",
      $summary['processed'],
      $summary['created'],
      $summary['updated'],
      $summary['dry_run'],
      $summary['failed']
    );
  }

  /**
   * Helper to parse command line arguments.
   */
  protected function parseOptions() {
    $options = [
      'nid' => NULL,
      'limit' => NULL,
      'dry-run' => FALSE,
    ];

    foreach (array_slice($_SERVER['argv'] ?? [], 1) as $arg) {
      if (!str_starts_with($arg, '--')) {
        continue;
      }

      $arg = substr($arg, 2);
      if ($arg === 'dry-run') {
        $options['dry-run'] = TRUE;
        continue;
      }

      if (str_contains($arg, '=')) {
        [$key, $value] = explode('=', $arg, 2);
        if (array_key_exists($key, $options)) {
          $options[$key] = is_numeric($value) ? (int) $value : $value;
        }
      }
    }

    return $options;
  }


  /**
   * Gets changed timestamps for every node translation before saving.
   */
  public function get_changed_times_by_translation(ContentEntityInterface $entity): array {
    $changed_times = [];

    foreach (array_keys($entity->getTranslationLanguages()) as $langcode) {
      if ($entity->hasTranslation($langcode)) {
        $changed_times[$langcode] = (int) $entity->getTranslation($langcode)->get('changed')->value;
      }
    }

    return $changed_times;
  }

  /**
   * Restores node changed timestamps modified by entity save().
   */
  public function restore_changed_times( NodeInterface $node, array $changed_times): void {
    $nid = (int) $node->id();
    $vid = (int) $node->getRevisionId();

    foreach ($changed_times as $langcode => $changed_time) {
      $this->database->update('node_field_data')
        ->fields(['changed' => $changed_time])
        ->condition('nid', $nid)
        ->condition('langcode', $langcode)
        ->execute();

      $this->database->update('node_field_revision')
        ->fields(['changed' => $changed_time])
        ->condition('nid', $nid)
        ->condition('vid', $vid)
        ->condition('langcode', $langcode)
        ->execute();
    }
  }



}