<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Xmas Budget Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="dashboard-page">
    <?php include 'scripts/nav.php'; ?>

    <main class="dashboard">
        <h1 class="dashboard-title">Dashboard</h1>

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

        <section class="budget-section">
            <div class="pie-chart" aria-label="Budget breakdown">
                <span class="pie-label label-food">57%</span>
                <span class="pie-label label-bills">48%</span>
                <span class="pie-label label-gifts">40%</span>
                <span class="pie-label label-travel">30%</span>
                <span class="pie-label label-savings">10%</span>
            </div>
            <div class="budget-copy">
                <h2>Budget</h2>
                <p class="income"><span>INCOME</span>£6600</p>
            </div>
        </section>

        <section class="send-section">
            <h2>Send money</h2>
            <form class="send-form">
                <label for="amount">Enter the amount</label>
                <input id="amount" name="amount" type="text" inputmode="decimal" value="£00.00">
            </form>
        </section>
    </main>

    <?php include 'scripts/footer.php'; ?>
</body>
</html>