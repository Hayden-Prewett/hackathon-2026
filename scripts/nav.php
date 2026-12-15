<?php $currentPage = basename($_SERVER['SCRIPT_NAME'] ?? ''); ?>
<nav class="mobile-bottom-nav" aria-label="Main navigation">
	<a class="mobile-nav-link<?= $currentPage === 'index.php' ? ' is-current' : '' ?>" href="index.php" <?= $currentPage === 'index.php' ? 'aria-current="page"' : '' ?>>
		<span class="material-symbols-rounded" aria-hidden="true">home</span>
		<span>Dashboard</span>
	</a>
	<a class="mobile-nav-link<?= $currentPage === 'budget.php' || $currentPage === 'create-budget.php' || $currentPage === 'view-budget.php' ? ' is-current' : '' ?>" href="budget.php" <?= $currentPage === 'budget.php' || $currentPage === 'create-budget.php' || $currentPage === 'view-budget.php' ? 'aria-current="page"' : '' ?>>
		<span class="material-symbols-rounded" aria-hidden="true">account_balance_wallet</span>
		<span>Budget</span>
	</a>
	<a class="mobile-nav-link<?= $currentPage === 'gift-search.php' ? ' is-current' : '' ?>" href="gift-search.php" <?= $currentPage === 'gift-search.php' ? 'aria-current="page"' : '' ?>>
		<span class="material-symbols-rounded" aria-hidden="true">redeem</span>
		<span>Gift search</span>
	</a>
	<?php if (isset($_SESSION['user_id'])): ?>
		<a class="mobile-nav-link" href="scripts/logout.php">
			<span class="material-symbols-rounded" aria-hidden="true">logout</span>
			<span>Logout</span>
		</a>
	<?php else: ?>
		<a class="mobile-nav-link" href="login.php">
			<span class="material-symbols-rounded" aria-hidden="true">login</span>
			<span>Login</span>
		</a>
	<?php endif; ?>
	<a class="mobile-nav-link<?= $currentPage === 'settings.php' ? ' is-current' : '' ?>" href="settings.php" <?= $currentPage === 'settings.php' ? 'aria-current="page"' : '' ?>>
		<span class="material-symbols-rounded" aria-hidden="true">settings</span>
		<span>Settings</span>
	</a>
</nav>
