<?php
/** Admin login in two steps, run by ilia-homepage/admin.js. @var callable $t @var callable $e */
?>
      <h1><?= $e($t('admin.login_title')) ?></h1>
      <p class="lead"><?= $e($t('admin.login_lead')) ?></p>

      <div class="admin-box">
        <p class="notice" id="notice" role="status" hidden></p>
        <p class="error" id="error" role="alert" hidden></p>

        <!-- Step 1: username and password -->
        <form class="form" id="login-form" hidden>
          <label for="username"><?= $e($t('admin.username')) ?></label>
          <input id="username" name="username" autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="50" required>

          <label for="password"><?= $e($t('admin.password')) ?></label>
          <input id="password" name="password" type="password" autocomplete="current-password" maxlength="200" required>

          <button class="button" type="submit"><?= $e($t('admin.login_button')) ?></button>
        </form>

        <!-- Step 2: the code from the SMS -->
        <form class="form" id="code-form" hidden>
          <p class="meta" id="code-sent"></p>

          <label for="code"><?= $e($t('admin.code')) ?></label>
          <input id="code" name="code" class="code-input" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required>

          <button class="button" type="submit"><?= $e($t('admin.code_button')) ?></button>
          <p class="start-over"><a href="#" id="start-over"><?= $e($t('admin.start_over')) ?></a></p>
        </form>
      </div>
      <noscript><p><?= $e($t('admin.no_js')) ?></p></noscript>
