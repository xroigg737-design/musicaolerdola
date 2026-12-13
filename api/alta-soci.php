<?php
/**
 * Recepció d'inscripcions de nous socis.
 *
 * Com a l'enquesta: primer es GUARDA la inscripció i després s'intenta
 * enviar l'avís per correu. Si el correu falla, la inscripció ja està desada.
 */

declare(strict_types=1);

require_once __DIR__ . '/lib/bootstrap.php';
require_once __DIR__ . '/lib/mailer.php';

aamo_nomes_post();

// ── Anti-spam ───────────────────────────────────────────────────────────────
if (aamo_text($_POST['web'] ?? '') !== '') {
    aamo_json(['success' => true]);
}

$visitant = aamo_hash_visitant();
if (!aamo_limit_peticions('soci-' . $visitant, 3, 3600)) {
    aamo_error('Ja hem rebut la teva inscripció. Gràcies!', 429);
}

// ── Validació ───────────────────────────────────────────────────────────────
$nom      = aamo_text($_POST['nom'] ?? '', 120);
$telefon  = aamo_text($_POST['telefon'] ?? '', 40);
$email    = aamo_text($_POST['email'] ?? '', 180);
$adreca   = aamo_text($_POST['adreca'] ?? '', 250);
$origen   = aamo_text($_POST['origen'] ?? '', 60);
$obs      = aamo_text_llarg($_POST['observacions'] ?? '', 1000);
$consent  = !empty($_POST['consentiment']);

if ($nom === '') {
    aamo_error('Cal indicar el nom i els cognoms.', 400);
}
if ($email === '' && $telefon === '') {
    aamo_error('Deixa\'ns almenys un correu electrònic o un telèfon.', 400);
}
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    aamo_error('El correu electrònic no és vàlid.', 400);
}
if (!$consent) {
    aamo_error('Cal acceptar la política de privacitat.', 400);
}

// ── Desem la inscripció ────────────────────────────────────────────────────
$registre = [
    'data'          => date('c'),
    'nom'           => $nom,
    'telefon'       => $telefon,
    'email'         => $email,
    'adreca'        => $adreca,
    'origen'        => $origen,
    'observacions'  => $obs,
    'consentiment'  => true,
    'visitant'      => $visitant,
];

if (!aamo_desa_registre('socis.jsonl', $registre)) {
    aamo_error('No hem pogut desar la inscripció. Torna-ho a provar en uns minuts.', 500);
}

// ── Avís per correu ────────────────────────────────────────────────────────
$cfg = aamo_config();
$correu_enviat = false;

$e = fn(string $t): string => htmlspecialchars($t, ENT_QUOTES, 'UTF-8');

$html = aamo_plantilla_correu(
    'Nova inscripció de soci/a',
    '<div style="margin-bottom:16px;padding:16px;background:#faf8f4;border-left:4px solid #c8a84e;">'
    . '<h2 style="margin:0 0 12px;font-size:18px;color:#4a1942;">Nova inscripció de soci/a</h2>'
    . '<table style="border-collapse:collapse;width:100%;font-size:14px;">'
    . '<tr><td style="padding:6px 12px 6px 0;font-weight:bold;width:30%;">Nom</td><td style="padding:6px 0;">' . $e($nom) . '</td></tr>'
    . '<tr><td style="padding:6px 12px 6px 0;font-weight:bold;">Telèfon</td><td style="padding:6px 0;">' . $e($telefon !== '' ? $telefon : '—') . '</td></tr>'
    . '<tr><td style="padding:6px 12px 6px 0;font-weight:bold;">Correu</td><td style="padding:6px 0;">' . ($email !== '' ? '<a href="mailto:' . $e($email) . '">' . $e($email) . '</a>' : '—') . '</td></tr>'
    . '<tr><td style="padding:6px 12px 6px 0;font-weight:bold;">Adreça</td><td style="padding:6px 0;">' . $e($adreca !== '' ? $adreca : '—') . '</td></tr>'
    . '<tr><td style="padding:6px 12px 6px 0;font-weight:bold;">Com ens ha conegut</td><td style="padding:6px 0;">' . $e($origen !== '' ? $origen : '—') . '</td></tr>'
    . '</table>'
    . ($obs !== '' ? '<p style="margin:12px 0 0;color:#6b5a6b;"><em>' . nl2br($e($obs)) . '</em></p>' : '')
    . '</div>'
);

$text = "Nova inscripció de soci/a\n\n"
    . "Nom: $nom\n"
    . "Telèfon: " . ($telefon !== '' ? $telefon : '—') . "\n"
    . "Correu: " . ($email !== '' ? $email : '—') . "\n"
    . "Adreça: " . ($adreca !== '' ? $adreca : '—') . "\n"
    . "Com ens ha conegut: " . ($origen !== '' ? $origen : '—') . "\n"
    . ($obs !== '' ? "\nObservacions:\n$obs\n" : '');

$correu_enviat = aamo_envia_correu(
    "Nova inscripció: $nom",
    $html,
    $text,
    ($email !== '') ? [$email, $nom] : null
);

aamo_json([
    'success' => true,
    'avis'    => $correu_enviat,
]);
