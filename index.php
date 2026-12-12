<?php
declare(strict_types=1);

require_once __DIR__ . '/src/Domain/RecipeRepositoryInterface.php';
require_once __DIR__ . '/src/Infrastructure/JsonRecipeRepository.php';
require_once __DIR__ . '/src/Application/RecipeService.php';

use App\Application\RecipeService;
use App\Infrastructure\JsonRecipeRepository;

$repository = new JsonRecipeRepository(__DIR__ . '/recipes_master.json');
$service = new RecipeService($repository);

$errorMessage = null;
$catalog = [
    'recipes' => [],
    'categories' => [],
    'tags' => [],
    'total' => 0,
];

try {
    $catalog = $service->getCatalog();
} catch (Throwable $e) {
    $errorMessage = 'Unable to load recipes right now.';
}

$safeJson = json_encode(
    $catalog['recipes'],
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Montoya Family Recipes</title>
  <link rel="stylesheet" href="assets/app.css?v=<?= (int) (@filemtime(__DIR__ . '/assets/app.css') ?: 1) ?>">
</head>
<body>
  <header class="site-header">
    <div class="header-inner">
      <div class="brand">
        <span class="brand-icon" aria-hidden="true">📖</span>
        <div>
          <h1>Montoya Family Recipes</h1>
          <p><?= $service->escape((string) $catalog['total']) ?> tested recipes with live scaling</p>
        </div>
      </div>

      <div class="search-wrap">
        <input
          id="search-input"
          class="search-input"
          type="search"
          placeholder="Search recipes or ingredients..."
          aria-label="Search recipes or ingredients"
        >
        <button id="search-clear" class="search-clear" type="button" aria-label="Clear search">&times;</button>
      </div>
    </div>
  </header>

  <main class="container">
    <?php if ($errorMessage !== null): ?>
      <div class="chef-notes" role="alert">
        <h4>Error</h4>
        <p><?= $service->escape($errorMessage) ?></p>
      </div>
    <?php else: ?>
      <nav class="category-bar" aria-label="Recipe categories">
        <button class="cat-pill active" type="button" data-category="all">
          <span>All</span>
          <span class="cat-count"><?= $service->escape((string) $catalog['total']) ?></span>
        </button>
        <button class="cat-pill cat-pill-fav" type="button" data-category="favorites">
          <span aria-hidden="true">★</span>
          <span>Favorites</span>
          <span id="fav-count" class="cat-count">0</span>
        </button>
        <?php foreach ($catalog['categories'] as $cat): ?>
          <button
            class="cat-pill"
            type="button"
            data-category="<?= $service->escape($cat['id']) ?>"
          >
            <span><?= $service->escape($cat['label']) ?></span>
            <span class="cat-count"><?= $service->escape((string) $cat['count']) ?></span>
          </button>
        <?php endforeach; ?>
      </nav>

      <?php if (!empty($catalog['tags'])): ?>
        <div class="tag-bar" role="group" aria-label="Filter by tag">
          <span class="tag-bar-label">Tags:</span>
          <?php foreach ($catalog['tags'] as $tag): ?>
            <button
              class="tag-pill"
              type="button"
              data-tag="<?= $service->escape($tag['id']) ?>"
            >
              <span><?= $service->escape($tag['label']) ?></span>
              <span class="tag-count"><?= $service->escape((string) $tag['count']) ?></span>
            </button>
          <?php endforeach; ?>
          <button id="clear-filters" class="clear-filters-btn" type="button">Reset filters</button>
        </div>
      <?php endif; ?>

      <section id="recent-section" class="recent-section" aria-label="Recently viewed recipes">
        <span class="recent-label">Recently viewed:</span>
        <div id="recent-list" class="recent-list"></div>
      </section>

      <div class="results-toolbar">
        <div id="results-meta" class="results-meta"></div>
        <label class="sort-wrap">
          <span class="sort-label">Sort:</span>
          <select id="sort-select" class="sort-select" aria-label="Sort recipes">
            <option value="default">Default</option>
            <option value="newest">Newest Added</option>
            <option value="az">A – Z</option>
            <option value="za">Z – A</option>
            <option value="favorites">Favorites First</option>
          </select>
        </label>
      </div>

      <div id="cross-category-hint" class="cross-hint" role="status" aria-live="polite"></div>
      <div id="recipe-grid" class="recipe-grid"></div>
      <div id="empty-state" class="empty-state">
        <p id="empty-state-msg">No recipes matched your search. Try another ingredient or clear the filter.</p>
      </div>
    <?php endif; ?>
  </main>

  <div id="modal-backdrop" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="modal-title">
    <div class="modal">
      <div class="modal-header">
        <div class="modal-title-wrap">
          <span id="modal-icon" class="modal-icon" aria-hidden="true"></span>
          <div>
            <h2 id="modal-title" class="modal-title"></h2>
            <p id="modal-subtitle" class="modal-subtitle"></p>
          </div>
        </div>
        <div class="modal-actions">
          <button id="modal-fav" class="fav-btn modal-fav-btn" type="button" aria-label="Toggle favorite" title="Favorite recipe">☆</button>
          <button id="modal-close" class="modal-close" type="button" aria-label="Close recipe">&times;</button>
        </div>
      </div>

      <div class="modal-body">
        <div id="modal-meta-strip" class="meta-strip"></div>
        <div id="scaler-box" class="scaler-box"></div>

        <div class="two-col">
          <section>
            <h3 class="section-title">Ingredients</h3>
            <div id="ingredients-container"></div>
          </section>
          <section>
            <h3 class="section-title">Instructions</h3>
            <div id="instructions-container"></div>
          </section>
        </div>

        <div id="chef-notes-container"></div>
        <div id="source-footer" class="source-footer"></div>
      </div>
    </div>
  </div>

  <script id="recipes-data" type="application/json"><?= $safeJson ?></script>
  <script src="assets/app.js?v=<?= (int) (@filemtime(__DIR__ . '/assets/app.js') ?: 1) ?>"></script>
</body>
</html>
