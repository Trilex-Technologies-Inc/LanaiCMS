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
    <div class="collapse bg-dark border-top border-secondary py-4" id="searchCollapse">
        <div class="container">
            <form action="module.php" method="get" class="row g-3">
                <input type="hidden" name="modname" value="search">
                <div class="col-12">
                    <label for="keyword" class="form-label text-light">Keyword</label>
                    <input type="text" class="form-control bg-secondary text-light border-0" id="keyword"
                           name="keyword">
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
                        <input class="form-check-input" type="radio" name="method" value="phase" id="methodPhase"
                               checked>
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
    <div class="collapse bg-dark border-top border-secondary py-4" id="loginCollapse">
        <div class="container">
            {include_php file="theme/bootstrap/block/login.inc.php"}
        </div>
    </div>

    {literal}
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const searchCollapseEl = document.getElementById('searchCollapse');
                const loginCollapseEl = document.getElementById('loginCollapse');
                const navbarCollapseEl = document.getElementById('navbarToggler');

                const searchCollapse = new bootstrap.Collapse(searchCollapseEl, {toggle: false});
                const loginCollapse = new bootstrap.Collapse(loginCollapseEl, {toggle: false});
                const navbarCollapse = new bootstrap.Collapse(navbarCollapseEl, {toggle: false});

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
    {/literal}
</header>

<main>
    <div id="myCarousel" class="carousel slide mb-6" data-bs-ride="carousel">

        {* Carousel indicators *}
        <div class="carousel-indicators">
            {foreach $banners as $i => $banner}
                <button type="button" data-bs-target="#myCarousel" data-bs-slide-to="{$i}" {if $i == 0}class="active"
                        aria-current="true"{/if} aria-label="Slide {$i+1}"></button>
            {/foreach}
        </div>

        {* Carousel slides *}
        <div class="carousel-inner">
            {foreach $banners as $i => $banner}
                <div class="carousel-item {if $i == 0}active{/if}">
                    <img {if $i == 0}fetchpriority="high" loading="eager"{else}loading="lazy" decoding="async"{/if} {if !empty($banner.srcset)}srcset="{$banner.srcset|escape:'html'}" sizes="100vw"{/if} src="{$banner.image|escape:'html'}" class="d-block w-100" alt="{$banner.title|escape:'html'}">
                    <div class="container">
                        <div class="carousel-caption {if $banner.position eq 'l'}caption-left{elseif $banner.position eq 'r'}caption-right{elseif $banner.position eq 't'}caption-top{elseif $banner.position eq 'b'}caption-bottom{else}caption-center{/if}"{if $banner.color} style="background-color: {$banner.color}b3;"{/if}>
                            <h1>{$banner.title}</h1>
                            <p class="opacity-75">{$banner.description}</p>
                            {if $banner.url}
                                <p><a class="btn btn-lg btn-primary" href="{$banner.url}">Learn more</a></p>
                            {/if}
                        </div>
                    </div>
                </div>
            {/foreach}
        </div>

        {* Carousel controls *}
        <button class="carousel-control-prev" type="button" data-bs-target="#myCarousel" data-bs-slide="prev">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Previous</span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#myCarousel" data-bs-slide="next">
            <span class="carousel-control-next-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Next</span>
        </button>
    </div>


    <div class="container marketing">
        <div class="row">
            {section name=i loop=$setBlockTop[0]}
                {$setBlockTop[0][i]}
            {/section}
        </div>
        <hr class="featurette-divider">
        <div class="row">
            {section name=i loop=$setBlockCenter[0]}
                {$setBlockCenter[0][i]}
            {/section}
        </div>
        <hr class="featurette-divider">
        <div class="row">
            {section name=i loop=$setBlockBottom[0]}
                {$setBlockBottom[0][i]}
            {/section}
        </div>
    </div>

    <footer class="container">
        <p class="float-end"><a href="#">Back to top</a></p>
        <p>&copy; 2017–{$smarty.now|date_format:"Y"} powered by <a href="https://lanaicms.com/">LanaiCMS</a></p>
    </footer>
</main>

<script defer src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>

<script defer src="assets/vendor/sweetalert2/sweetalert2.all.min.js"></script>
<script defer src="assets/js/lanai-bootstrap-icons.js"></script>
