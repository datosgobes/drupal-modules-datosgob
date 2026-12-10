<?php
/**
  * Copyright (C) 2026 Entidad Pública Empresarial Red.es
  *
  * This file is part of "dge_metatag_node_add (datos.gob.es)".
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
namespace Drupal\dge_metatag_node_add\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

class MetatagFormsSettingsForm extends ConfigFormBase {

  protected function getEditableConfigNames() {
    return ['dge_metatag_node_add.settings'];
  }

  public function getFormId() {
    return 'dge_metatag_node_add_settings_form';
  }

  public function buildForm(array $form, FormStateInterface $form_state) {

    $config = $this->config('dge_metatag_node_add.settings');

    $routes = [
      'empresa_reutilizadora' => 'Crear Empresa',
      'aplicacion' => 'Crear Aplicación',
      'iniciativa' => 'Crear Iniciativa',
    ];

    foreach ($routes as $key => $label) {

      $form[$key] = [
        '#type' => 'details',
        '#title' => $label,
        '#open' => TRUE,
        '#maxlength' => 130,
      ];

      $fields = [
        'description',
        'og_site_name',
        'og_type',
        'og_title',
        'og_description',
        'og_image',
        'article_author',
        'twitter_card',
        'twitter_description',
        'twitter_title',
        'twitter_image',
      ];

      foreach ($fields as $field) {

        $form[$key][$key . '_' . $field] = [
          '#type' => 'textfield',
          '#title' => $field,
          '#default_value' => $config->get($key . '.' . $field) ?? '',
        ];
      }
    }

    return parent::buildForm($form, $form_state);
  }

  public function submitForm(array &$form, FormStateInterface $form_state) {

    $config = $this->configFactory()->getEditable('dge_metatag_node_add.settings');

    $routes = ['empresa_reutilizadora', 'aplicacion', 'iniciativa'];

    $fields = [
      'description',
      'og_site_name',
      'og_type',
      'og_title',
      'og_description',
      'og_image',
      'article_author',
      'twitter_card',
      'twitter_description',
      'twitter_title',
      'twitter_image',
    ];

    foreach ($routes as $route) {

      foreach ($fields as $field) {

        $config->set(
          $route . '.' . $field,
          $form_state->getValue($route . '_' . $field)
        );
      }
    }


    if (!$config->get('langcode')) {
      $config->set(
        'langcode',
        \Drupal::languageManager()->getDefaultLanguage()->getId()
      );
    }

    $config->save();

    parent::submitForm($form, $form_state);
  }

}