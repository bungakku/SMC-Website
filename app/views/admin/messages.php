<?php /** @var array $rows */ ?>
<div class="page-title"><h1>Contact messages</h1></div>
<?php if (!$rows): ?><p class="empty">No messages yet.</p><?php else: ?>
<div class="tbl-wrap"><table class="tbl"><thead><tr><th>From</th><th>Subject</th><th>Received</th><th class="r">Actions</th></tr></thead><tbody>
<?php foreach ($rows as $m): ?><tr class="<?= $m['is_read'] ? '' : 'unread' ?>"><td><strong><?= e($m['name']) ?></strong><br><small><?= e($m['email']) ?></small></td><td><?= e($m['subject'] ?: mb_strimwidth((string) $m['message'], 0, 60, '…')) ?></td><td><?= e(fmt_date($m['created_at'], 'd M Y, H:i')) ?></td>
<td class="r actions-cell"><a class="btn small" href="<?= e(url('admin/messages/' . $m['id'])) ?>">Open</a>
<form method="post" action="<?= e(url('admin/messages/' . $m['id'] . '/delete')) ?>" data-confirm="Delete this message?"><?= csrf_field() ?><button class="btn small danger">Delete</button></form></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?>
