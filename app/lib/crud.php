<?php
declare(strict_types=1);

/** Field definition shorthand. */
function F(string $name, string $label, string $type = 'text', array $o = []): array
{
    return ['name' => $name, 'label' => $label, 'type' => $type] + $o;
}

function media_rel(?string $v): string
{
    $v = trim((string) $v);
    if (BASE !== '' && str_starts_with($v, BASE . '/')) {
        $v = substr($v, strlen(BASE) + 1);
    }
    return ltrim($v, '/') === $v || preg_match('#^https?://#i', $v) ? $v : ltrim($v, '/');
}

function dt_local($v): string
{
    return $v ? date('Y-m-d\TH:i', strtotime((string) $v)) : '';
}

/** "Sample text" panel for a content form: fills title / summary / text with readable placeholder text (assets/js/admin.js). */
function sample_box_html(array $map): string
{
    $ids = [];
    foreach (['title', 'summary', 'body'] as $k) {
        if (!empty($map[$k])) {
            $ids[$k] = 'f_' . $map[$k];
        }
    }
    return '<details class="sample-box" data-sample data-sample-map="' . e((string) json_encode($ids)) . '">'
        . '<summary>Sample text generator <span class="muted small">– placeholder text instead of Lorem ipsum</span></summary>'
        . '<div class="sample-in">'
        . '<p class="help">Fills the title, the short summary' . (isset($ids['body']) ? ' and the text' : '') . ' with readable placeholder text. Only empty boxes are filled. Nothing is saved until you press Save.</p>'
        . '<div class="sample-row">'
        . '<div class="field"><label for="sample_topic">Topic (optional)</label><input type="text" id="sample_topic" maxlength="60" placeholder="e.g. admissions" autocomplete="off"></div>'
        . (isset($ids['body'])
            ? '<div class="field"><label for="sample_n">Paragraphs</label><input type="number" id="sample_n" min="1" max="5" value="2"></div>'
            : '')
        . '</div>'
        . '<div class="field field-check"><label><input type="checkbox" id="sample_replace"> Replace what is already written</label></div>'
        . '<div class="sample-go"><button type="button" class="btn" data-sample-go>Generate</button> <span class="small muted" role="status" aria-live="polite" data-sample-msg></span></div>'
        . '</div></details>';
}

/** "Import from Word" panel for a content form with a text box: converts a .docx in the browser and fills the editor (assets/js/admin.js; engine in assets/js/vendor/docx-converter.js, loaded only when a file is chosen). */
function docx_box_html(array $map): string
{
    $ids = [];
    foreach (['title', 'summary', 'body'] as $k) {
        if (!empty($map[$k])) {
            $ids[$k] = 'f_' . $map[$k];
        }
    }
    return '<details class="docx-box" data-docx data-docx-map="' . e((string) json_encode($ids)) . '" data-docx-src="' . e(asset('js/vendor/docx-converter.js')) . '">'
        . '<summary>Import from Word <span class="muted small">– turn a .docx file into page text</span></summary>'
        . '<div class="docx-in">'
        . '<p class="help">Headings, bold / italic, lists, tables, links and pictures are kept. Everything is converted in your browser; pictures are saved to the Media library only when you press Insert. Nothing is saved to the page until you press Save.</p>'
        . '<div class="field"><label for="docx_file">Word file (.docx, up to 20 MB)</label>'
        . '<input type="file" id="docx_file" accept=".docx,application/vnd.openxmlformats-officedocument.wordprocessingml.document" data-docx-file></div>'
        . '<p class="small muted" role="status" aria-live="polite" data-docx-msg></p>'
        . '<div data-docx-result hidden>'
        . '<details class="docx-notes" data-docx-notes hidden><summary data-docx-notes-sum></summary><ul data-docx-notes-list></ul></details>'
        . '<div class="docx-prev-wrap"><p class="docx-prev-h" id="docx_prev_h">Preview</p><div class="docx-prev prose" data-docx-prev tabindex="0" role="region" aria-labelledby="docx_prev_h"></div></div>'
        . '<div class="docx-opts">'
        . '<div class="field"><label for="docx_mode">Where to put it</label><select id="docx_mode" data-docx-mode>'
        . '<option value="append">After the existing text</option><option value="replace">Replace the existing text</option></select></div>'
        . (isset($ids['title']) ? '<div class="field field-check"><label><input type="checkbox" id="docx_fill" checked data-docx-fill> Fill an empty title' . (isset($ids['summary']) ? ' and summary' : '') . ' from the document</label></div>' : '')
        . '</div>'
        . '<div class="docx-go"><button type="button" class="btn" data-docx-go>Insert into the text box</button></div>'
        . '</div>'
        . '</div></details>';
}

function field_html(array $f, $v): string
{
    $n = e($f['name']);
    $id = 'f_' . $n;
    $label = e($f['label']);
    $help = !empty($f['help']) ? '<small class="help">' . e($f['help']) . '</small>' : '';
    $req = !empty($f['required']) ? ' required' : '';
    $star = !empty($f['required']) ? ' <span class="req" aria-hidden="true">*</span>' : '';
    $max = !empty($f['max']) ? ' maxlength="' . (int) $f['max'] . '"' : '';
    $val = e($v ?? '');
    $lab = "<label for=\"$id\">$label$star</label>";
    switch ($f['type']) {
        case 'checkbox':
            return '<div class="field field-check"><label><input type="checkbox" name="' . $n . '" value="1"' . ($v ? ' checked' : '') . '> ' . $label . '</label>' . $help . '</div>';
        case 'textarea':
            return '<div class="field">' . $lab . '<textarea id="' . $id . '" name="' . $n . '" rows="' . (int) ($f['rows'] ?? 4) . '"' . $req . $max . '>' . $val . '</textarea>' . $help . '</div>';
        case 'map':
            return '<div class="field">' . $lab . '<textarea id="' . $id . '" name="' . $n . '" rows="3" spellcheck="false" autocomplete="off" placeholder="&lt;iframe src=&quot;https://www.google.com/maps/embed?pb=…&quot; …&gt;&lt;/iframe&gt;">' . $val . '</textarea>' . $help . '</div>';
        case 'richtext':
            return '<div class="field">' . $lab . '<div class="rte" data-rte data-links="' . e(rte_link_list()) . '"><textarea id="' . $id . '" name="' . $n . '" class="rte-src" rows="14">' . $val . '</textarea></div>' . $help . '</div>';
        case 'select':
            $o = '';
            foreach ($f['options'] as $k => $t) {
                $o .= '<option value="' . e((string) $k) . '"' . ((string) $k === (string) $v ? ' selected' : '') . '>' . e($t) . '</option>';
            }
            return '<div class="field">' . $lab . '<select id="' . $id . '" name="' . $n . '"' . $req . '>' . $o . '</select>' . $help . '</div>';
        case 'datetime':
            return '<div class="field">' . $lab . '<input type="datetime-local" id="' . $id . '" name="' . $n . '" value="' . e(dt_local($v)) . '"' . $req . '>' . $help . '</div>';
        case 'image':
            $src = $v ? e(media_url((string) $v)) : '';
            return '<div class="field"><span class="lbl">' . $label . $star . '</span>'
                . '<div class="imgfield" data-imgfield><input type="hidden" id="' . $id . '" name="' . $n . '" value="' . $val . '">'
                . '<div class="imgprev">' . ($src ? '<img src="' . $src . '" alt="">' : '<span>No image</span>') . '</div>'
                . '<div class="imgbtns"><button type="button" class="btn small" data-pick>Choose / upload</button> <button type="button" class="btn small ghost" data-clear>Remove</button></div></div>' . $help . '</div>';
        case 'file':
            return '<div class="field">' . $lab . '<div class="filefield" data-filefield><input type="text" id="' . $id . '" name="' . $n . '" value="' . $val . '"' . $req . ' placeholder="Upload a file or paste a link">'
                . '<button type="button" class="btn small" data-upload>Upload file</button><input type="file" hidden></div>' . $help . '</div>';
        case 'pairs':
            $rows = '';
            $list = is_array($v) ? $v : (json_decode((string) $v, true) ?: []);
            $row = fn($t, $u) => '<div class="pair"><input type="text" name="' . $n . '_t[]" value="' . e($t) . '" placeholder="Title" maxlength="80"><input type="text" name="' . $n . '_u[]" value="' . e($u) . '" placeholder="Link (https://… or /page)" maxlength="500"><button type="button" class="btn small ghost" data-remove aria-label="Remove row">×</button></div>';
            foreach ($list as $p) {
                $rows .= $row($p['title'] ?? '', $p['url'] ?? '');
            }
            return '<div class="field"><span class="lbl">' . $label . '</span><div class="pairs" data-pairs><div class="pair-rows">' . $rows . '</div>'
                . '<template>' . $row('', '') . '</template><button type="button" class="btn small" data-add>+ Add row</button></div>' . $help . '</div>';
        case 'password':
            return '<div class="field">' . $lab . '<input type="password" id="' . $id . '" name="' . $n . '" autocomplete="new-password"' . $req . '>' . $help . '</div>';
        case 'color':
            return '<div class="field">' . $lab . '<input type="color" id="' . $id . '" name="' . $n . '" value="' . ($val ?: '#000000') . '">' . $help . '</div>';
        case 'video':
            return '<div class="field">' . $lab . '<input type="text" id="' . $id . '" name="' . $n . '" value="' . $val . '" maxlength="1200" placeholder="https://www.youtube.com/watch?v=…  or  https://vimeo.com/…" autocomplete="off" inputmode="url" spellcheck="false">' . $help . '</div>';
        case 'number':
            return '<div class="field">' . $lab . '<input type="number" id="' . $id . '" name="' . $n . '" value="' . $val . '"' . $req . (isset($f['min']) ? ' min="' . (int) $f['min'] . '"' : '') . (isset($f['max']) ? ' max="' . (int) $f['max'] . '"' : '') . ' step="' . e($f['step'] ?? '1') . '">' . $help . '</div>';
        default:
            $type = in_array($f['type'], ['url', 'email', 'text'], true) ? $f['type'] : 'text';
            if ($type === 'url') {
                $type = 'text'; // allow relative links
            }
            return '<div class="field">' . $lab . '<input type="' . $type . '" id="' . $id . '" name="' . $n . '" value="' . $val . '"' . $req . $max . ($f['type'] === 'url' ? ' placeholder="https://… or /page"' : '') . ' autocomplete="off">' . $help . '</div>';
    }
}

/** @return array{0:array,1:array} data, errors */
function crud_collect(array $fields, array $src, array $files = []): array
{
    $data = [];
    $err = [];
    foreach ($fields as $f) {
        $n = $f['name'];
        $raw = $src[$n] ?? null;
        if (is_array($raw) && $f['type'] !== 'pairs') {
            $raw = '';
        }
        $label = $f['label'];
        switch ($f['type']) {
            case 'checkbox':
                $data[$n] = $raw ? 1 : 0;
                continue 2;
            case 'richtext':
                $val = clean_html((string) $raw);
                break;
            case 'textarea':
                $val = mb_substr(trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string) $raw) ?? ''), 0, (int) ($f['max'] ?? 5000));
                break;
            case 'url':
                $val = clean_url((string) $raw, (int) ($f['max'] ?? 500));
                break;
            case 'map':
                $val = map_embed_url((string) $raw);
                if ($val === '' && trim((string) $raw) !== '') {
                    $err[] = "$label: this link cannot be shown on the page. In Google Maps choose Share → Embed a map → COPY HTML and paste the whole code here. (Short links such as maps.app.goo.gl cannot be embedded.)";
                }
                break;
            case 'video':
                $vid = video_parse((string) $raw);
                $val = $vid ? $vid['url'] : mb_substr(trim((string) $raw), 0, 1200); // a refused link stays in the box so it can be corrected (nothing is saved while there is an error)
                if (!$vid && trim((string) $raw) !== '') {
                    $err[] = "$label: this is not a YouTube or Vimeo link. Paste the video's web address (for example https://www.youtube.com/watch?v=… or https://vimeo.com/123456789) or its embed code.";
                }
                break;
            case 'file':
                $val = clean_url((string) $raw, 500);
                break;
            case 'image':
                $val = clean_url(media_rel((string) $raw), 255);
                break;
            case 'email':
                $val = mb_strtolower(clean_text((string) $raw, 190));
                if ($val !== '' && !filter_var($val, FILTER_VALIDATE_EMAIL)) {
                    $err[] = "$label is not a valid email address.";
                }
                break;
            case 'number':
                $val = ($raw === null || $raw === '') ? null : (is_numeric($raw) ? $raw + 0 : null);
                if ($val === null && $raw !== '' && $raw !== null) {
                    $err[] = "$label must be a number.";
                }
                break;
            case 'select':
                $val = (string) $raw;
                if (!array_key_exists($val, $f['options'])) {
                    $val = (string) array_key_first($f['options']);
                }
                break;
            case 'datetime':
                $t = $raw ? strtotime((string) $raw) : false;
                $val = $t ? date('Y-m-d H:i:s', $t) : null;
                break;
            case 'color':
                $val = preg_match('/^#[0-9a-fA-F]{6}$/', (string) $raw) ? strtolower((string) $raw) : '';
                break;
            case 'pairs':
                $t = $src[$n . '_t'] ?? [];
                $u = $src[$n . '_u'] ?? [];
                $list = [];
                foreach ((array) $t as $i => $title) {
                    $title = clean_text((string) $title, 80);
                    $link = clean_url((string) ($u[$i] ?? ''), 500);
                    if ($title !== '' && $link !== '') {
                        $list[] = ['title' => $title, 'url' => $link];
                    }
                }
                $val = json_encode($list, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            case 'password':
                $val = (string) $raw;
                break;
            default:
                $val = clean_text((string) $raw, (int) ($f['max'] ?? 255));
        }
        if (!empty($f['required']) && ($val === '' || $val === null)) {
            $err[] = "$label is required.";
        }
        $data[$n] = ($val === '' && !empty($f['nullable'])) ? null : $val;
    }
    return [$data, $err];
}

function crud_entity(string $key): array
{
    static $all = null;
    $all ??= require APP . '/admin/entities.php';
    if (!isset($all[$key])) {
        abort(404);
    }
    $def = $all[$key];
    require_perm($def['perm']);
    $def['key'] = $key;
    return $def;
}

function crud_rows(array $def): array
{
    if (!empty($def['rows'])) {
        return ($def['rows'])();
    }
    return DB::all('SELECT * FROM `' . $def['table'] . '` ORDER BY ' . $def['order']);
}

function crud_list(string $key): void
{
    $def = crud_entity($key);
    $rows = crud_rows($def);
    admin_page('admin/crud_list', ['def' => $def, 'rows' => $rows], $def['plural']);
}

function crud_form(string $key, ?string $id = null): void
{
    $def = crud_entity($key);
    $row = null;
    if ($id !== null) {
        $row = DB::one('SELECT * FROM `' . $def['table'] . '` WHERE id = ?', [(int) $id]);
        if (!$row) {
            abort(404, 'Record not found.');
        }
    }
    $errors = [];
    $vals = $row ?? ($def['defaults'] ?? []);
    if (is_post()) {
        csrf_check();
        [$data, $errors] = crud_collect($def['fields'], $_POST);
        if (!$errors && !empty($def['before'])) {
            $msg = ($def['before'])($data, $row, $id ? (int) $id : null);
            if ($msg) {
                $errors[] = $msg;
            }
        }
        if (!$errors) {
            try {
                $newId = DB::tx(function () use ($def, $data, $row, $id) {
                    if ($row) {
                        if (!empty($def['timestamps'])) {
                            $data['updated_at'] = now();
                        }
                        DB::update($def['table'], $data, 'id = ?', [(int) $id]);
                        $rid = (int) $id;
                    } else {
                        if (!empty($def['timestamps'])) {
                            $data['created_at'] = $data['updated_at'] = now();
                        } elseif (!empty($def['created'])) {
                            $data['created_at'] = now();
                        }
                        if (!empty($def['sortable']) && !array_key_exists('sort_order', $data)) {
                            $sc = $def['scope'] ?? null;
                            $data['sort_order'] = 1 + (int) ($sc
                                ? DB::val('SELECT MAX(sort_order) FROM `' . $def['table'] . "` WHERE `$sc` = ?", [$data[$sc] ?? 0])
                                : DB::val('SELECT MAX(sort_order) FROM `' . $def['table'] . '`'));
                        }
                        $rid = DB::insert($def['table'], $data);
                    }
                    if (!empty($def['after'])) {
                        ($def['after'])($rid, $data, $row);
                    }
                    return $rid;
                });
                audit(($row ? 'update ' : 'create ') . $key, '#' . $newId);
                flash(($def['label']) . ' saved.');
                redirect('admin/c/' . $key . (!empty($def['stay']) ? '/' . $newId : ''));
            } catch (RuntimeException $ex) {
                $errors[] = $ex->getMessage();
            } catch (PDOException $ex) {
                error_log($ex->getMessage());
                $errors[] = ($ex->errorInfo[1] ?? 0) === 1062 ? 'Another record already uses the same unique value (e.g. slug or email).' : 'Could not save. Please check the values and try again.';
            }
        }
        $vals = array_merge((array) $row, $_POST, $data ?? []);
    }
    admin_page('admin/crud_form', ['def' => $def, 'row' => $row, 'vals' => $vals, 'errors' => $errors], ($row ? 'Edit ' : 'New ') . $def['label']);
}

function crud_delete(string $key, string $id): void
{
    $def = crud_entity($key);
    csrf_check();
    $row = DB::one('SELECT * FROM `' . $def['table'] . '` WHERE id = ?', [(int) $id]);
    if ($row) {
        $msg = !empty($def['can_delete']) ? ($def['can_delete'])($row) : null;
        if ($msg) {
            flash($msg, 'err');
        } else {
            DB::tx(function () use ($def, $row) {
                if (!empty($def['on_delete'])) {
                    ($def['on_delete'])($row);
                }
                DB::exec('DELETE FROM `' . $def['table'] . '` WHERE id = ?', [(int) $row['id']]);
            });
            audit('delete ' . $key, '#' . $id);
            flash($def['label'] . ' deleted.');
        }
    }
    redirect('admin/c/' . $key);
}

function crud_move(string $key, string $id, string $dir): void
{
    $def = crud_entity($key);
    csrf_check();
    if (empty($def['sortable'])) {
        abort(404);
    }
    $t = $def['table'];
    $row = DB::one("SELECT * FROM `$t` WHERE id = ?", [(int) $id]);
    if ($row) {
        $sc = $def['scope'] ?? null;
        $sibs = $sc ? DB::all("SELECT id FROM `$t` WHERE `$sc` = ? ORDER BY sort_order, id", [$row[$sc]]) : DB::all("SELECT id FROM `$t` ORDER BY sort_order, id");
        $ids = array_map(fn($r) => (int) $r['id'], $sibs);
        $i = array_search((int) $id, $ids, true);
        $j = $dir === 'up' ? $i - 1 : $i + 1;
        if ($i !== false && isset($ids[$j])) {
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
        }
        DB::tx(function () use ($t, $ids) {
            foreach ($ids as $n => $rid) {
                DB::exec("UPDATE `$t` SET sort_order = ? WHERE id = ?", [$n + 1, $rid]);
            }
        });
    }
    redirect('admin/c/' . $key);
}

function admin_page(string $tpl, array $vars, string $title, bool $wide = false): void
{
    $content = capture($tpl, $vars);
    view('admin/layout', ['content' => $content, 'title' => $title, 'wide' => $wide]);
}

function cell_html(array $col, array $row): string
{
    [$name, , $fmt] = $col + [2 => null];
    $v = $row[$name] ?? null;
    if ($fmt instanceof Closure) {
        return $fmt($row);
    }
    return match ($fmt) {
        'date' => $v ? e(fmt_date($v, 'd M Y, H:i')) : '<span class="muted">—</span>',
        'bool' => $v ? '<span class="badge ok">Yes</span>' : '<span class="badge off">No</span>',
        'status' => '<span class="badge ' . ($v === 'published' || $v === '1' || $v === 1 ? 'ok' : ($v === 'scheduled' ? 'warn' : 'off')) . '">' . e(is_numeric($v) ? ($v ? 'Published' : 'Hidden') : ucfirst((string) $v)) . '</span>',
        'image' => $v ? '<img class="thumb" src="' . e(media_url($v)) . '" alt="" loading="lazy">' : '',
        default => e(mb_strimwidth((string) $v, 0, 90, '…')),
    };
}

/** JSON list of published pages for the editor's link dialog (title + site-relative address). */
function rte_link_list(): string
{
    static $json = null;
    if ($json === null) {
        $items = [];
        foreach (all_pages() as $p) {
            $items[] = ['title' => (string) $p['title'], 'value' => page_url($p)];
        }
        $json = (string) json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
    return $json;
}
