<?php if ($test): ?>
<div class="mail-mode"><?= icon('eye', 16) ?><p><b>Modo prueba.</b> Cada correo te llega a vos, con el destinatario en el asunto, y no al cliente.<?php if ((user()['role'] ?? '') === 'admin'): ?> Lo cambiás en <a href="<?= url('crm/correo/plantillas') ?>#modo">Plantillas de correo</a>.<?php endif; ?></p></div>
<?php endif; ?>
