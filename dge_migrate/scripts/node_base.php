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
 * Base class creating nodes
 */
class DgeNode {

    protected $logger;
    public $node;
    private $baseimagespath = '/sites/default/files/';

    public function __construct(string $type, string $title, string $langcode) {
        $this->logger = \Drupal::logger('dge_migrate');

        $this->node = Drupal\node\Entity\Node::create([
            'type'        => $type,
            'title'       => $title,
            'status'      => 1,
            'uid'         => 1,
            'langcode'    => $langcode,
            'created'     => \Drupal::time()->getCurrentTime(),
        ]);
    }

    public function set(string $name, string $value) {
        $this->node->set($name, $value);
    }

    public function setFieldValue(string $name, array $values) {
        $this->node->set($name, $values);
    }

    public function setUrlContenido(string $url) {
        if ($this->validate_url_drupal($url)) {
            $this->node->set('field_url_contenido', [
                'uri' => 'internal:' . $url,
            ]);
        } else {
            $this->logger->error('Url not valid: @url', ['@url' => $url]);
        }
    }
    
    /* Set custom field 'field_tipo
        checks if the type exists in a taxonomy and associates it with it
    */
    public function setTipo(string $tipo, array $tipos) {
        $find_tipo = array_search($tipo, $tipos, true);
        if ($find_tipo) {
            $this->node->set('field_tipo', $find_tipo);
        } else {
            $this->logger->warning('Tipo Not found or empty: @tipo, when creating node: @titulo',
                                    ['@tipo' => $tipo, '@titulo' => $this->node->getTitle()]);
        }
    }
    
    /* Set custom field 'field_tipo
        checks if the type exists in a taxonomy and associates it with it
    */
    public function setListaVideos(string $tipo, array $tipos) {
        $find_tipo = array_search($tipo, $tipos, true);
        if ($find_tipo) {
            $this->node->set('field_lista_videos', $find_tipo);
        } else {
            $this->logger->warning('Tipo Lista Videos Not found or empty: @tipo, when creating node: @titulo',
                                    ['@tipo' => $tipo, '@titulo' => $this->node->getTitle()]);
        }
    }
       /* Set custom field 'field_bio_sector
        checks if the type exists in a taxonomy and associates it with it
    */
    public function setSector(string $sector, array $sectores) {
        $find_sector = array_search($sector, $sectores, true);
        if ($find_sector) {
            $this->node->set('field_bio_sector', $find_sector);
        } else {
            $this->logger->warning('Sector Not found or empty: @sector, when creating node: @titulo',
             ['@sector' => $sector, '@titulo' => $this->node->getTitle()]);
        }
    }

    public function setFechaDocumento(string $fecha_documento) {
        $date = new Drupal\Core\Datetime\DrupalDateTime($fecha_documento);
        $this->node->set('field_fecha_del_documento', [ 'value' => $date->format('Y-m-d') ]);
    }
        
    public function setFechaPublicacionContenido(string $fecha_documento) {
        $date = new Drupal\Core\Datetime\DrupalDateTime($fecha_documento);
        $this->node->set('field_fecha_publicacion_contenid', $date->format(Drupal\datetime\Plugin\Field\FieldType\DateTimeItemInterface::DATETIME_STORAGE_FORMAT));
    }

        /*
    * Look for image in Drupal filesystem, it found associate this image with the field_image
    */
    public function setImage(string $imagen, string $imagen_alt, string $imagen_titulo) {

        $fid = $this->get_file_id_from_url($imagen);
        if ($fid) {
            $this->node->set('field_image', ['target_id' => $fid,
                                             'alt' => $imagen_alt,
                                             'title' => $imagen_titulo ]);
        } else {
            $this->logger->warning('File not found or not valid: @url', ['@url' => $imagen]);
        }
    }

    public function setTranslation(string $langcode, string $titulo_en, string $description_en, string $url_en) {
        $translation = $this->node->addTranslation($langcode);
        $translation->title = $titulo_en;
        $translation->set('field_descripcion', [
                            'value' => $description_en,
                            'format' => 'full_html',
                        ]);
        $translation->set('field_url_contenido', [
                'uri' => 'internal:' . $url_en,
        ]);
        //$translation->set('field_url_contenido', $url_en);
        $translation->set('moderation_state', 'published');
    }

    public function setContenidoRelacionado(string $url) {

        if (trim($url) === '') {
            return;
		}

		$node = $this->load_node_from_url($url);

		if ($node) {
			$this->node->set('field_contenido_relacionado', [
				['target_id' => $node->id()],
													
			]);
		}
		else {
			$this->logger->warning(
				'Related content not found. Source node: "@title". URL: @url',
				[
					'@title' => $this->node->getTitle(),
					'@url' => $url,
				]
			);
		}
    }

    public function setTranslationVideo(string $langcode, string $titulo_en, string $description_en, string $url_en) {
        $translation = $this->node->addTranslation($langcode);
        $translation->title = $titulo_en;	  
        $translation->set('field_descripcion', [
                            'value' => $description_en,
                            'format' => 'full_html',
                        ]);
        $translation->set('field_url_video_youtube', $url_en);
        $translation->set('moderation_state', 'published');
						  
    }

    public function save() {
        $this->node->save();
    }

    public function hasTranslation(string $langcode) {
        return $this->node->hasTranslation($langcode);
    }

    public function id() {
        return $this->node->id();
    }

     public function getTitle() {
        return $this->node->getTitle();
    }

    /**
     * Get file ID from a public or private file URL.
     *
     * @param string $url
     *   The absolute or relative file URL.
     *
     * @return int|null
     *   The file ID (fid) or NULL if not found.
     */
    private function get_file_id_from_url(string $url): ?int {
        
        $url = $this->normalizePathImage($url);
        if (!$url) {
            return NULL;
        }
        $url = $this->validatePathImage($url);
        if (!$url) {
            return NULL;
        }
        $drupal_uri = 'public://' . ltrim(str_replace($this->baseimagespath, '', $url), '/');

        $files = \Drupal::entityTypeManager()
            ->getStorage('file')
            ->loadByProperties(['uri' => $drupal_uri]);

        if (!empty($files)) {
            /** @var \Drupal\file\Entity\File $file */
            $file = reset($files);
            return (int) $file->id();
        }

        return NULL;
    }

    private function validate_url_drupal(string $url) {
        return Drupal\Component\Utility\UrlHelper::isValid($url);
    }


    public static  function getVocabularyTerms(string $vid): array {
        $term_storage = \Drupal::entityTypeManager()->getStorage('taxonomy_term');

        $ids = $term_storage->getQuery()
            ->accessCheck(FALSE)
            ->condition('vid', $vid)
            ->execute();

        $terms = $term_storage->loadMultiple($ids);

        $result = [];
        foreach ($terms as $term) {
            $result[$term->id()] = $term->getName();
        }

        return $result;
    }


    public function updateUrlAliasses() {
        $languages = $this->node->getTranslationLanguages();
        foreach ($languages as $id => $language) {
          $translation = $this->node->getTranslation($language->getId());
          \Drupal::service('pathauto.generator')->updateEntityAlias($translation, 'create', ['force' => true]);
          // show urls updated
          /*
          $path_alias = \Drupal::service('path_alias.manager')->getAliasByPath('/node/'. $this->node->id(), $language->getId());
          if ($path_alias) {
            dump("Updating url aliases =%s \n", $path_alias);
          }
          */
      }
    }

    private function validatePathImage(string $path) {
        
        $path = urldecode($path);
        $componentes = parse_url($path);
        $path = $componentes['path'];
        
        $extensiones_permitidas = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if (!in_array($extension, $extensiones_permitidas, TRUE)) {
            return FALSE;
        } else {
            return $path;
        }
    }

    /**
     * Checks if a node with the given title and language already exists.
     */
    public static  function nodeExists(string $title, string $langcode, string $type): bool {
        $query = \Drupal::entityTypeManager()->getStorage('node')->getQuery();
        
        $nids = $query
            ->accessCheck(FALSE)
            ->condition('type', $type)
            ->condition('title', trim($title))
            ->condition('langcode', strtolower(trim($langcode)))
            ->range(0, 1)
            ->execute();

        return !empty($nids);
    }


    /*
       remove image preset styles
    */
    private function normalizePathImage(string $path) {
        $pattern = '/^\/?sites\/([^\/]+)\/files\/styles\/([^\/]+)\/(public|private)\/(.+?\.(?:png|gif|jpg|jpeg|webp|svg))(?:\?itok=([a-zA-Z0-9_-]+))?$/i';
        if (preg_match($pattern, $path, $matches)) {
            // 4. image route without styles   '2025-12/imagen-2025balance.png'
            $path = $this->baseimagespath.$matches[4];
        }
        return $path;
    }

    /**
     * Loads a node entity from a given internal or external URL.
     *
     * @param string $url
     *   The URL to resolve.
     *
     * @return \Drupal\node\NodeInterface|null
     *   The loaded node entity, or NULL if not found or not a node URL.
     */
    private function load_node_from_url(string $url) {
        try {
            if ($url == '') {
                return false;
            }
            $request = Symfony\Component\HttpFoundation\Request::create($url);

            /** @var \Drupal\Core\Routing\RouteMatchInterface $route_match */
            $route_match = \Drupal::service('router.no_access_checks')->matchRequest($request);

            if (isset($route_match['_route']) && $route_match['_route'] === 'entity.node.canonical') {
                $nid = $route_match['node']->id();
                return  Drupal\node\Entity\Node::load($nid);
            }
        } catch (\Exception $e) {
            \Drupal::logger('dge_migrate')->error('Error loading node from URL: @msg', ['@msg' => $e->getMessage()]);
        }
        return false;
    }

    public function newImageVideo(string $imagen, string $imagen_alt, string $imagen_titulo) {
        $resolver = \Drupal::service('extension.path.resolver')->getPath('module', 'dge_migrate');
        $image_path = $resolver . '/scripts/load/images_videos/'.$imagen;
                try {
            $data = file_get_contents($image_path);
            $directory =  'public://images/'.date('Y').'/'.date('m').'/';
            $file_system = \Drupal::service('file_system');
            // check or create folder
            $file_system->prepareDirectory($directory, \Drupal\Core\File\FileSystemInterface::CREATE_DIRECTORY | \Drupal\Core\File\FileSystemInterface::MODIFY_PERMISSIONS);
            $destination = $directory . basename($image_path);
            $file_repository = \Drupal::service('file.repository');
            // Replace if exists
            $file = $file_repository->writeData($data, $destination, \Drupal\Core\File\FileSystemInterface::EXISTS_REPLACE);
            $fid = (int) $file->id();

            if ($file) {
                $this->node->set('field_image', ['target_id' => $fid,
                                         'alt' => $imagen_alt,
                                         'title' => $imagen_titulo ]);
												  
															
            }
        } catch (\Exception $e) {
            throw new \Exception(sprintf("Error saving image : %s", $e->getMessage()));
        }
					 
    }
}