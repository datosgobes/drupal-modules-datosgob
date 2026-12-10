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
 * One-off script to change documentacion nodes to guia_informe.
 *
 * Usage:
 *   drush php:script migrar_guia_informe.php
 *   drush php:script migrar_guia_informe.php -- --nid=123
 *   drush php:script migrar_guia_informe.php -- --limit=100
 *   drush php:script migrar_guia_informe.php -- --dry-run
 */

require_once __DIR__ . '/migrar_base.php';

$migrator = new DocumentacionMigrator();
$migrator->run([
  'target_bundle' => 'guia_informe',
  'tipos' => [340, 343]
]);