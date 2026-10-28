<?php
/**
 * Testimonials: Stimmen von Kundinnen und Kunden, einmal hier erfassen,
 * dann auf Seiten mit dem Block «Testimonial» einsetzen.
 *   testimonials.php          Liste und neues Testimonial
 *   testimonials.php?id=3     bearbeiten
 */
require __DIR__ . '/_init.php';
require_login();

$id = (int) ($_GET['id'] ?? 0);
$editing = $id ? testimonial_get($id) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) ($_POST['action'] ?? '');
    $postId = (int) ($_POST['id'] ?? 0);

    if ($action === 'save') {
        $name = mb_substr(trim(strip_tags((string) ($_POST['name'] ?? ''))), 0, 80);
        $quote = clean_tr($_POST['quote'] ?? []);
        if ($quote['de'] === '' || $name === '') {
            flash('Bitte mindestens Zitat und Name ausfüllen.', 'error');
            redirect(url('admin/testimonials.php' . ($postId ? '?id=' . $postId : '')));
        }
        // Projekt nur, wenn es wirklich ein Projekt ist
        $entryId = (int) ($_POST['entry_id'] ?? 0);
        $project = $entryId ? entry_get($entryId) : null;
        $values = [
            to_json($quote),
            $name,
            to_json(clean_tr($_POST['role'] ?? [])),
            mb_substr(trim(strip_tags((string) ($_POST['company'] ?? ''))), 0, 80),
            media_get((int) ($_POST['media_id'] ?? 0), 'image') ? (int) $_POST['media_id'] : null,
            $project && $project['type'] === 'project' ? $project['id'] : null,
            !empty($_POST['show_on_home']) ? 1 : 0,
            now(),
        ];
        if ($postId && testimonial_get($postId)) {
            q('UPDATE testimonials SET quote = ?, name = ?, role = ?, company = ?, media_id = ?, entry_id = ?, show_on_home = ?, updated_at = ?
               WHERE id = ?', array_merge($values, [$postId]));
        } else {
            $position = (int) q('SELECT COALESCE(MAX(position), -1) + 1 FROM testimonials')->fetchColumn();
            q('INSERT INTO testimonials (quote, name, role, company, media_id, entry_id, show_on_home, updated_at, position, created_at)
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', array_merge($values, [$position, now()]));
        }
        flash('Testimonial gespeichert.');
        redirect(url('admin/testimonials.php'));
    }

    if ($action === 'delete') {
        q('DELETE FROM testimonials WHERE id = ?', [$postId]);
        flash('Testimonial gelöscht. Blöcke, die es verwendet haben, bleiben leer.');
        redirect(url('admin/testimonials.php'));
    }

    // ↑ ↓: mit dem Nachbarn den Platz tauschen
    if ($action === 'up' || $action === 'down') {
        $list = testimonials();
        $ids = array_column($list, 'id');
        $i = array_search($postId, $ids, true);
        $j = $i === false ? false : ($action === 'up' ? $i - 1 : $i + 1);
        if ($i !== false && isset($ids[$j])) {
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
            foreach ($ids as $position => $tid) {
                q('UPDATE testimonials SET position = ? WHERE id = ?', [$position, $tid]);
            }
        }
        redirect(url('admin/testimonials.php'));
    }
    redirect(url('admin/testimonials.php'));
}

$list = testimonials();
$projects = entries('project', false);
$t = $editing ?? ['id' => 0, 'quote' => [], 'name' => '', 'role' => [], 'company' => '', 'media_id' => 0, 'entry_id' => 0, 'show_on_home' => false];

admin_head('Testimonials', 'testimonials');
?>
<div class="settings">
  <form method="post" class="panel" data-settings>
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
    <div class="panel__head">
      <h2><?= $editing ? 'Testimonial bearbeiten' : 'Neues Testimonial' ?></h2>
      <?php if ($editing): ?><p class="hint"><a href="<?= e(url('admin/testimonials.php')) ?>">Abbrechen und neues anlegen</a></p><?php endif; ?>
    </div>

    <label class="field">
      <span class="field__label">Zitat</span>
      <textarea name="quote[de]" rows="4" maxlength="1000" required placeholder="Was wurde über deine Arbeit gesagt?"><?= e($t['quote']['de'] ?? '') ?></textarea>
    </label>
    <input type="hidden" name="quote[en]" value="<?= e($t['quote']['en'] ?? '') ?>">

    <div class="settings-grid">
      <label class="field">
        <span class="field__label">Name</span>
        <input type="text" name="name" value="<?= e($t['name']) ?>" maxlength="80" required placeholder="z. B. Anna Muster">
      </label>
      <label class="field">
        <span class="field__label">Rolle</span>
        <input type="text" name="role[de]" value="<?= e($t['role']['de'] ?? '') ?>" maxlength="80" placeholder="z. B. Marketingleiterin">
      </label>
      <input type="hidden" name="role[en]" value="<?= e($t['role']['en'] ?? '') ?>">
      <label class="field">
        <span class="field__label">Firma</span>
        <input type="text" name="company" value="<?= e($t['company']) ?>" maxlength="80" placeholder="z. B. Valida">
      </label>
      <label class="field">
        <span class="field__label">Zugehöriges Projekt</span>
        <select name="entry_id">
          <option value="0">Kein Projekt</option>
          <?php foreach ($projects as $p): ?>
            <option value="<?= $p['id'] ?>" <?= $t['entry_id'] === $p['id'] ? 'selected' : '' ?>><?= e(entry_title($p) . ($p['status'] === 'published' ? '' : ' (Entwurf)')) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <?= admin_media_pick('media_id', (int) $t['media_id'], 'Bild (z. B. Porträt oder Logo)', 'image') ?>
    </div>

    <label class="check"><input type="checkbox" name="show_on_home" value="1" <?= $t['show_on_home'] ? 'checked' : '' ?>> Auf Home zeigen</label>
    <p class="hint">Erscheint überall, wo ein Block «Testimonial» mit «Alle mit ‹Auf Home zeigen›» steht, z. B. auf Home. Das Projekt erscheint als Link «Zum Projekt», sobald es online ist.</p>

    <div class="row"><button class="btn btn--primary" type="submit">Testimonial speichern</button></div>
  </form>

  <section class="panel">
    <div class="panel__head">
      <h2>Alle Testimonials</h2>
      <p class="hint">Die Reihenfolge gilt auch auf der Website.</p>
    </div>
    <?php if (!$list): ?>
      <p class="empty">Noch keine Testimonials.</p>
    <?php else: ?>
      <table class="simple-table">
        <thead><tr><th>Name</th><th>Zitat</th><th>Home</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($list as $i => $item): ?>
            <tr>
              <td><a href="<?= e(url('admin/testimonials.php?id=' . $item['id'])) ?>"><?= e($item['name']) ?></a></td>
              <td class="muted"><?= e(mb_strimwidth(tr($item['quote'], 'de'), 0, 70, '…')) ?></td>
              <td><?= $item['show_on_home'] ? 'Ja' : '' ?></td>
              <td class="actions">
                <form method="post" style="display:inline">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= $item['id'] ?>">
                  <button class="btn btn--small btn--ghost" type="submit" name="action" value="up" aria-label="Nach oben" <?= $i === 0 ? 'disabled' : '' ?>>↑</button>
                  <button class="btn btn--small btn--ghost" type="submit" name="action" value="down" aria-label="Nach unten" <?= $i === count($list) - 1 ? 'disabled' : '' ?>>↓</button>
                  <a class="btn btn--small" href="<?= e(url('admin/testimonials.php?id=' . $item['id'])) ?>">Bearbeiten</a>
                  <button class="btn btn--small btn--ghost btn--danger" type="submit" name="action" value="delete" data-confirm="Testimonial von «<?= e($item['name']) ?>» löschen?">Löschen</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </section>
</div>
<?php admin_foot(['picker.js', 'settings.js']);
