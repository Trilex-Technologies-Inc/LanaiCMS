<header data-bs-theme="dark">
  <nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top shadow">
    <div class="container-fluid">
      <a class="navbar-brand fw-bold text-uppercase" href="{$smarty.server.PHP_SELF|dirname}">
        {if $logo neq ''}
          <img src="{$logo}" alt="{$siteName}" class="img-fluid" style="max-height:40px;">
        {/if}
        {if $showSiteName eq '1'}
          {$siteName}
        {/if}
      </a>

      {include_php file="blocks/bmenu/index.php"}
    </div>
  </nav>

  <!-- Search Collapse -->
  <div class="collapse bg-dark border-top border-secondary py-4 mt-5" id="searchCollapse">
    <div class="container">
      <form action="module.php" method="get" class="row g-3">
        <input type="hidden" name="modname" value="search">
        <div class="col-12">
          <label for="keyword" class="form-label text-light">Keyword</label>
          <input type="text" class="form-control bg-secondary text-light border-0" id="keyword" name="keyword">
        </div>
        <div class="col-12">
          <label for="item" class="form-label text-light">Locate in</label>
          <select name="item" id="item" class="form-select bg-secondary text-light border-0 mb-2">
            <option value="content">Content</option>
            <option value="forum">Forum</option>
          </select>
          <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="method" value="word" id="methodWord">
            <label class="form-check-label text-light" for="methodWord">Word</label>
          </div>
          <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="method" value="phase" id="methodPhase" checked>
            <label class="form-check-label text-light" for="methodPhase">Phrase</label>
          </div>
        </div>
        <div class="col-12">
          <button type="submit" class="btn btn-outline-light w-100">Search</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Login Collapse -->
  <div class="collapse bg-dark border-top border-secondary py-4 mt-5" id="loginCollapse">
    <div class="container">
      {include_php file="theme/bootstrap/block/login.inc.php"}
    </div>
  </div>

  <script>
    document.addEventListener('DOMContentLoaded', () => {
      const searchCollapseEl = document.getElementById('searchCollapse');
      const loginCollapseEl = document.getElementById('loginCollapse');
      const navbarCollapseEl = document.getElementById('navbarToggler');

      const searchCollapse = new bootstrap.Collapse(searchCollapseEl, { toggle: false });
      const loginCollapse = new bootstrap.Collapse(loginCollapseEl, { toggle: false });
      const navbarCollapse = new bootstrap.Collapse(navbarCollapseEl, { toggle: false });

      // Mutual collapse: search
      searchCollapseEl.addEventListener('show.bs.collapse', () => {
        loginCollapse.hide();
        navbarCollapse.hide();
      });

      // Mutual collapse: login
      loginCollapseEl.addEventListener('show.bs.collapse', () => {
        searchCollapse.hide();
        navbarCollapse.hide();
      });

      // Mutual collapse: navbar menu
      navbarCollapseEl.addEventListener('show.bs.collapse', () => {
        searchCollapse.hide();
        loginCollapse.hide();
      });
    });
  </script>
</header>

<main>
  <!-- Content pages render their own title and body. -->
  {if $nameModule|strstr:'content'}
    {$setModule}
  {else}
    <div class="container module-content-shell">
      <div class="row gy-5">
        {if $nameModule|strstr:'forum'}
          <div class="col-md-12">
            <div class="article-content bg-white p-4 rounded shadow-sm">
              {$setModule}
            </div>
          </div>

        {elseif $nameModule|strstr:'contact' || $nameModule|strstr:'ezshopingcart'}
          {$setModule}
        {else}
          <div class="col-md-12">
            <div class="article-content bg-white p-4 rounded shadow-sm">
              {$setModule}
            </div>
          </div>

        
        {/if}
      </div>
    </div>
  {/if}
</main>

<footer class="container">
  <p class="float-end">
    <a href="#">Back to top</a>
  </p>
  <p>&copy; 2017–{$smarty.now|date_format:"Y"} powered by <a href="https://lanaicms.com/">LanaiCMS</a> </p>

</footer>

<script defer src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script defer src="assets/vendor/sweetalert2/sweetalert2.all.min.js"></script>
<script defer src="assets/js/lanai-bootstrap-icons.js"></script>
