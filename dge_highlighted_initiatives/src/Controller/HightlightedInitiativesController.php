<?php

/**
  * Copyright (C) 2026 Entidad Pública Empresarial Red.es
  *
  * This file is part of "dge_highlighted_initiatives (datos.gob.es)".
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

namespace Drupal\dge_hightlighted_initiatives\Controller;

use Drupal\Component\Serialization\Json;
use Drupal\Core\Controller\ControllerBase;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Language\LanguageManagerInterface;
use Drupal\Component\Utility\UrlHelper;

/**
 * HightlightedInitiativesController class
 */
class HightlightedInitiativesController extends ControllerBase {

  /**
   * The entity type manager service.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityManager;

  /**
   * The Language Manager.
   *
   * @var \Drupal\Core\Language\LanguageManagerInterface
   */
  protected $languageManager;

  /**
   * Constructs a new DatasetsAlternativesController.
   * 
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityManager
   *   Entity type manager.
   * @param \Drupal\Core\Language\LanguageManagerInterface; $languageManager
   *   Language Manager.
   */
  public function __construct(EntityTypeManagerInterface $entityManager, LanguageManagerInterface $languageManager) {
    $this->entityManager = $entityManager;
    $this->languageManager = $languageManager;
  }

    /**
   * {@inheritDoc}
   */
  
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('entity_type.manager'),
      $container->get('language_manager')
    );
  }

  public function checkUrl(Request $request) {

        $url = $request->get('url');
        $res = [];
        if (!UrlHelper::isValid($url, TRUE)) {
              $res['error_code'] = 404;
              $res['error_msg'] = 'Invalid url param';
              return new JsonResponse($res, 404);
        }

        if (!isset($url)){
            $res['error_code'] = 404;
            $res['error_msg'] = 'url param is missing';
            return new JsonResponse($res, 404);
        }
        
        $res['hightlighted_initiatives'] = t('No Hightlighted Initiatives Founded for this url param.');
        $datasets = [];
        $terms = $this->entityManager->getStorage('taxonomy_term')->loadTree(vid: 'iniciativas_destacadas', load_entities: TRUE);
        foreach ($terms as $term) {
            $url_values = $term->get('field_url')->getValue();
            $url_term = $url_values[0]['uri'] ?? '';

            $titulo_interno = $term->get('field_titulo_interno')->getValue();

            if(trim($url_term) === trim($url)) {
                $dataset = [
                    'titulo' =>  $term->getName(),
                    'url' => $url_term,
                    'titulo_interno' => $titulo_interno[0]['value'] ?? '',
                    'titulo_interno_languages' => [
                        'en' => $term->getTranslation('en')->get('field_titulo_interno')->value,
                        'es' => $term->getTranslation('es')->get('field_titulo_interno')->value,
                        'ca' => $term->getTranslation('ca')->get('field_titulo_interno')->value,
                        'gl' => $term->getTranslation('gl')->get('field_titulo_interno')->value,
                        'eu' => $term->getTranslation('eu')->get('field_titulo_interno')->value
                    ]
                ]; 
                array_push($datasets, $dataset);
                $res['hightlighted_initiatives'] = $datasets;
            }
        }
        return new JsonResponse($res);      
    }
}