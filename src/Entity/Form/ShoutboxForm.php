<?php

declare(strict_types=1);

namespace Drupal\shoutbox\Entity\Form;

use Drupal\Core\Entity\ContentEntityForm;
use Drupal\Core\Form\FormStateInterface;

/**
 * Form controller for Shoutbox edit forms.
 *
 * @ingroup shoutbox
 */
class ShoutboxForm extends ContentEntityForm {

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $form = parent::buildForm($form, $form_state);

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function save(array $form, FormStateInterface $form_state) {
    $entity = $this->entity;
    $is_new = $entity->isNew();

    $status = parent::save($form, $form_state);

    if ($is_new) {
      $this->messenger()->addMessage($this->t('Created the %label Shoutbox.', [
        '%label' => $entity->label(),
      ]));
    }
    else {
      $this->messenger()->addMessage($this->t('Saved the %label Shoutbox.', [
        '%label' => $entity->label(),
      ]));
    }
    $form_state->setRedirect('entity.shout.collection');

    return $status;
  }

}
