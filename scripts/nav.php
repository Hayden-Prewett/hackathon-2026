<?php $currentPage = basename($_SERVER['SCRIPT_NAME'] ?? ''); ?>
<nav class="mobile-bottom-nav" aria-label="Main navigation">
	<a class="mobile-nav-link<?= $currentPage === 'index.php' ? ' is-current' : '' ?>" href="index.php" <?= $currentPage === 'index.php' ? 'aria-current="page"' : '' ?>>
		<span class="material-symbols-rounded" aria-hidden="true">home</span>
		<span>Dashboard</span>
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
	<a class="mobile-nav-link" href="create-budget.php">
		<span class="material-symbols-rounded" aria-hidden="true">edit_calendar</span>
		<span>Create budget</span>
	</a>
	<a class="mobile-nav-link" href="view-budget.php">
		<span class="material-symbols-rounded" aria-hidden="true">pie_chart</span>
		<span>View budget</span>
	</a>
	<a class="mobile-nav-link" href="settings.php">
		<span class="material-symbols-rounded" aria-hidden="true">settings</span>
		<span>Settings</span>
	</a>
</nav>
