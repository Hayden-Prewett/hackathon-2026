<!DOCTYPE html>
<html lang="en">
<!-- Page metadata and stylesheet -->
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Xmas Budget Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="dashboard-page">
    <!-- Shared site navigation -->
    <?php include 'scripts/nav.php'; ?>

    <!-- Dashboard content -->
    <main class="dashboard">
        <h1 class="dashboard-title">Dashboard</h1>

        <!-- Saved payment cards -->
        <section class="cards-section">
            <h2>My cards</h2>
            <div class="cards-row">
                <article class="credit-card" aria-label="Credit card">
                    <p class="card-type">CREDIT CARD</p>
                    <div class="chip"></div>
                    <p class="card-number">1111&nbsp;&nbsp;2222&nbsp;&nbsp;3333&nbsp;&nbsp;4444</p>
                    <div class="card-meta">
                        <span>1234</span>
                        <span>VALID<br>THRU&nbsp;&nbsp;01/28</span>
                    </div>
                    <p class="cardholder">FIRSTNAME LASTNAME</p>
                </article>

                <button class="add-card" type="button" aria-label="Add a new card">
                    <span class="plus">+</span>
                    <span>Add<br>new<br>card</span>
                </button>
            </div>
        </section>

        <!-- Savings account balance and jar -->
        <section class="saving-section">
            <h2>Savings account</h2>
            <div class="saving-card">
                <strong>£1000</strong>
                <div class="savings-jar" aria-label="Savings jar">
                    <span class="jar-lid"></span>
                    <span class="jar-body">SAVINGS</span>
                    <span class="coin coin-one"></span>
                    <span class="coin coin-two"></span>
                    <span class="coin coin-three"></span>
                </div>
            </div>
        </section>

        <!-- Budget chart, category legend, and income -->
        <section class="budget-section">
            <div class="budget-visual">
                <div class="pie-chart" role="img" aria-label="Example budget breakdown: Food 30%, Bills 25%, Gifts 20%, Travel 15%, Savings 10%. Total 100%.">
                    <span class="pie-total"><strong>100%</strong><small>planned</small></span>
                </div>
                <ul class="budget-legend" aria-label="Example budget categories">
                    <li><span class="legend-swatch swatch-food"></span><span>Food</span><strong>30%</strong></li>
                    <li><span class="legend-swatch swatch-bills"></span><span>Bills</span><strong>25%</strong></li>
                    <li><span class="legend-swatch swatch-gifts"></span><span>Gifts</span><strong>20%</strong></li>
                    <li><span class="legend-swatch swatch-travel"></span><span>Travel</span><strong>15%</strong></li>
                    <li><span class="legend-swatch swatch-savings"></span><span>Savings</span><strong>10%</strong></li>
                </ul>
            </div>
            <div class="budget-copy">
                <h2>Budget</h2>
                <p class="income"><span>INCOME</span>£6600</p>
            </div>
        </section>

        <!-- Send money form -->
        <section class="send-section">
            <h2>Send money</h2>
            <form class="send-form">
                <label for="amount">Enter the amount</label>
                <input id="amount" name="amount" type="text" inputmode="decimal" value="£00.00">
            </form>
        </section>
    </main>

    <!-- Shared site footer -->
    <?php include 'scripts/footer.php'; ?>
</body>
</html>