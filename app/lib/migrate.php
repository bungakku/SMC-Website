<?php
declare(strict_types=1);

/** Current schema version. Bump when install/schema.sql changes and add a step below. */
const DB_VERSION = 10;

/** Upgrades an older database in place (safe to run repeatedly). */
function migrate_run(): void
{
    if ((int) setting('db_version', 0) >= DB_VERSION) {
        return;
    }
    try {
        $has = fn(string $col): bool => (bool) DB::val(
            'SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            ['posts', $col]
        );
        // v2: events + pinned notices on posts
        if (!$has('event_date')) {
            DB::exec('ALTER TABLE posts ADD COLUMN event_date DATETIME NULL AFTER publish_at');
        }
        if (!$has('pinned')) {
            DB::exec('ALTER TABLE posts ADD COLUMN pinned TINYINT(1) NOT NULL DEFAULT 0 AFTER event_date');
        }
        // v3: YouTube videos on the home page
        DB::exec('CREATE TABLE IF NOT EXISTS videos (
          id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
          title VARCHAR(200) NOT NULL,
          url VARCHAR(300) NOT NULL,
          yt_id CHAR(11) NOT NULL,
          caption VARCHAR(300) NULL,
          poster VARCHAR(255) NULL,
          sort_order INT NOT NULL DEFAULT 0,
          status TINYINT(1) NOT NULL DEFAULT 1
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        // v4: optional User ID (username) for sign-in
        if (!(bool) DB::val('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', ['users', 'username'])) {
            DB::exec('ALTER TABLE users ADD COLUMN username VARCHAR(40) NULL AFTER name, ADD UNIQUE KEY uq_username (username)');
        }
        // v5: per-page "show the page title" switch (default on = unchanged look)
        if (!(bool) DB::val('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', ['pages', 'show_title'])) {
            DB::exec('ALTER TABLE pages ADD COLUMN show_title TINYINT(1) NOT NULL DEFAULT 1 AFTER show_in_footer');
        }
        // v6: Internal / Practical marks may be "none" (NULL) per subject; existing 0 values stay 0
        foreach (['internal', 'practical'] as $col) {
            if (DB::val('SELECT IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', ['result_subjects', $col]) === 'NO') {
                DB::exec('ALTER TABLE result_subjects MODIFY `' . $col . '` DECIMAL(6,2) NULL DEFAULT NULL');
            }
        }
        // v7: optional YouTube / Vimeo video on a post (shown in the Campus News card and on the post page)
        if (!$has('video_url')) {
            DB::exec('ALTER TABLE posts ADD COLUMN video_url VARCHAR(300) NULL AFTER pinned');
        }
        // v8: marking schemes (Classes VIII / IX two-phase, 80+20, 50+50 ...). Additive only: existing results keep their
        // columns and values untouched; every new column is nullable or has a default.
        DB::exec('CREATE TABLE IF NOT EXISTS result_schemes (
          id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
          name VARCHAR(80) NOT NULL,
          kind VARCHAR(10) NOT NULL,
          config TEXT NOT NULL,
          active TINYINT(1) NOT NULL DEFAULT 1,
          created_at DATETIME NOT NULL,
          updated_at DATETIME NOT NULL,
          UNIQUE KEY uq_scheme_name (name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        DB::exec('CREATE TABLE IF NOT EXISTS result_scheme_rules (
          id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
          scheme_id INT UNSIGNED NOT NULL DEFAULT 0,
          class_key VARCHAR(40) NOT NULL DEFAULT \'\',
          subject_key VARCHAR(80) NOT NULL DEFAULT \'\',
          term VARCHAR(60) NOT NULL DEFAULT \'\',
          year VARCHAR(20) NOT NULL DEFAULT \'\',
          sort_order INT NOT NULL DEFAULT 0,
          KEY k_scheme (scheme_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        $hasCol = fn(string $tbl, string $col): bool => (bool) DB::val(
            'SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$tbl, $col]
        );
        if (!$hasCol('results', 'outcome')) {
            DB::exec('ALTER TABLE results ADD COLUMN outcome VARCHAR(8) NOT NULL DEFAULT \'\' AFTER grade');
        }
        $add = [
            'p1_ext' => 'DECIMAL(6,2) NULL DEFAULT NULL', 'p1_int' => 'DECIMAL(6,2) NULL DEFAULT NULL',
            'p2_ext' => 'DECIMAL(6,2) NULL DEFAULT NULL', 'p2_int' => 'DECIMAL(6,2) NULL DEFAULT NULL',
            'absent' => 'TINYINT UNSIGNED NOT NULL DEFAULT 0', 'scheme_id' => 'INT UNSIGNED NULL DEFAULT NULL',
            'cfg' => 'TEXT NULL', 'outcome' => 'VARCHAR(8) NOT NULL DEFAULT \'\'',
        ];
        foreach ($add as $col => $def) {
            if (!$hasCol('result_subjects', $col)) {
                DB::exec('ALTER TABLE result_subjects ADD COLUMN `' . $col . '` ' . $def);
            }
        }
        // a scheme subject whose External is not entered yet is stored as NULL (never as a confirmed zero)
        if (DB::val('SELECT IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', ['result_subjects', 'external']) === 'NO') {
            DB::exec('ALTER TABLE result_subjects MODIFY `external` DECIMAL(6,2) NULL DEFAULT 0');
        }
        // v9 (1.11.1): a blank Internal / Practical no longer makes a scheme subject "Awaited"; re-evaluate the saved scheme rows once
        if ((int) setting('db_version', 0) < 9) {
            $n = res_recalc_scheme_rows();
            if ($n > 0) {
                error_log(date('c') . " migrate v9: re-evaluated $n scheme subject row(s)");
            }
        }
        // v10 (1.12.0): classic grades are labelled with the NBSE key (A1 .. E2); labels only, no marks change
        if ((int) setting('db_version', 0) < 10) {
            $n = res_relabel_classic_grades();
            if ($n > 0) {
                error_log(date('c') . " migrate v10: relabelled $n classic subject grade(s)");
            }
        }
        if (setting('home_items', '') === '') {
            set_setting('home_items', '4');
        }
        set_setting('db_version', (string) DB_VERSION);
    } catch (Throwable $e) {
        error_log(date('c') . ' migrate: ' . $e->getMessage());
    }
}
