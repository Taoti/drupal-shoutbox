<?php

declare(strict_types=1);

namespace Drupal\shoutbox\Entity\Form;

use Drupal\Core\Entity\ContentEntityForm;
use Drupal\Core\Form\FormStateInterface;

/**
 * Form controller for Shout edit forms.
 *
 * @ingroup shoutbox
 */
class ShoutForm extends ContentEntityForm {

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $form = parent::buildForm($form, $form_state);

    $form['actions']['submit']['#value'] = $this->t('Send the message');

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function save(array $form, FormStateInterface $form_state) {
    /** @var \Drupal\shoutbox\Entity\Shout $entity */
    $entity = $this->entity;

    $status = parent::save($form, $form_state);

    $this->messenger()->addMessage($this->t('Message sent', [
      '%label' => $entity->label(),
    ]));

    return $status;
  }

}
