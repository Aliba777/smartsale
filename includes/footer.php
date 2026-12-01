</main>

<footer class="site-footer">
  <div class="container">
    <div class="footer-grid">

      <div class="footer-about">
        <a href="<?= APP_URL ?>/" class="logo footer-logo">
          <div class="logo-mark">
            <svg viewBox="0 0 24 24" style="width:18px;height:18px;stroke:#fff;fill:none;stroke-width:2.5;stroke-linecap:round"><path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/></svg>
          </div>
          SmartSale<span style="color:var(--blue)">AI</span>
        </a>
        <p>AI ұсынымдары бар интернет-дүкен. Сізге ыңғайлы тауарды жылдам табамыз.</p>
      </div>

      <div class="footer-col">
        <h4>Сатып алушыларға</h4>
        <ul>
          <li><a href="<?= APP_URL ?>/catalog/">Тауарлар каталогы</a></li>
          <li><a href="<?= APP_URL ?>/cart/">Себет</a></li>
          <li><a href="<?= APP_URL ?>/account/orders.php">Тапсырыстарым</a></li>
          <li><a href="<?= APP_URL ?>/account/favorites.php">Таңдаулылар</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h4>Сервис</h4>
        <ul>
          <li><a href="<?= APP_URL ?>/chatbot/">AI-кеңесші</a></li>
          <li><a href="#">Жеткізу және төлем</a></li>
          <li><a href="#">Тауарды қайтару</a></li>
          <li><a href="#">Кепілдік</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h4>Дүкен туралы</h4>
        <ul>
          <li><a href="#">Біз туралы</a></li>
          <li><a href="#">Байланыс</a></li>
          <li><a href="#">Вакансиялар</a></li>
          <li><a href="#">Құпиялылық саясаты</a></li>
        </ul>
      </div>

    </div>

    <div class="footer-bottom">
      <p>© <?= date('Y') ?> SmartSale AI. ЕҰУ оқу жобасы, АЖ-45 тобы.</p>
      <p>PHP <?= PHP_VERSION ?> · MySQL 8 · PDO</p>
    </div>
  </div>
</footer>

<script src="<?= APP_URL ?>/assets/js/main.js"></script>
</body>
</html>
