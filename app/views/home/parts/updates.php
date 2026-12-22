<?php /* Home section: updates. Needs: $feed, $newsBase */ ?>
<?php if (array_filter($feed, fn($c) => !empty($c['items']))): ?>
<?php view('partials/updates', ['feed' => $feed, 'newsBase' => $newsBase]); ?>
<?php endif; ?>
