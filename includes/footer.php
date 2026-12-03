<?php
$verScript = file_exists(__DIR__ . '/../js/script.js') ? filemtime(__DIR__ . '/../js/script.js') : time();
?>
    </main>
  </div>
</div>

<!-- Command Palette Modal (Ctrl+K) -->
<div class="cmd-backdrop" id="cmd-backdrop">
  <div class="cmd-modal">
    <div class="cmd-input-wrap">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color:var(--color-slate-400);"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
      <input type="text" id="cmd-input" class="cmd-input" placeholder="Ketik nama menu atau fitur... (ESC untuk tutup)" autocomplete="off">
    </div>
    <div class="cmd-results" id="cmd-results"></div>
  </div>
</div>

<!-- Floating Toast Container -->
<div id="toast-container"></div>

<script src="<?= $base ?>js/script.js?v=<?= $verScript ?>"></script>
</body>
</html>
