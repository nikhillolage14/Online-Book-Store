<?php
require_once 'config/database.php';
require_once 'vendor/autoload.php';
session_start();

if(!isset($_SESSION['user_id']) || !isset($_SESSION['current_order_id']) || !isset($_SESSION['rental_details'])) {
    header('Location: index.php');
    exit();
}

$rental_details = $_SESSION['rental_details'];

// Handle payment submission
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        // Initialize Stripe
        \Stripe\Stripe::setApiKey('your_stripe_secret_key');

        // Create a payment intent
        $payment_intent = \Stripe\PaymentIntent::create([
            'amount' => $rental_details['total'] * 100, // Amount in cents
            'currency' => 'usd',
            'payment_method_types' => ['card'],
            'metadata' => [
                'order_id' => $_SESSION['current_order_id'],
                'rental_type' => 'book_rental'
            ]
        ]);

        // Redirect to payment page
        header('Location: payment.php?payment_intent=' . $payment_intent->client_secret);
        exit();

    } catch(Exception $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rental Checkout - Online Book Store</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://js.stripe.com/v3/"></script>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="container mt-4">
        <div class="row">
            <div class="col-md-8">
                <h2>Rental Checkout</h2>
                
                <?php if(isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <div class="card mb-4">
                    <div class="card-header">
                        <h4>Rental Summary</h4>
                    </div>
                    <div class="card-body">
                        <table class="table">
                            <tr>
                                <th>Rent per Day</th>
                                <td>₹<?php echo number_format($rental_details['rent_per_day'], 2); ?></td>
                            </tr>
                            <tr>
                                <th>Duration</th>
                                <td><?php echo $rental_details['rental_days']; ?> days</td>
                            </tr>
                            <tr>
                                <th>Rental Cost</th>
                                <td>₹<?php echo number_format($rental_details['total_rent'], 2); ?></td>
                            </tr>
                            <tr>
                                <th>Deposit Amount</th>
                                <td>₹<?php echo number_format($rental_details['deposit'], 2); ?></td>
                            </tr>
                            <tr>
                                <th>Total Amount</th>
                                <td><strong>₹<?php echo number_format($rental_details['total'], 2); ?></strong></td>
                            </tr>
                        </table>
                        <div class="alert alert-info">
                            <strong>Note:</strong> The deposit amount will be refunded when you return the book in good condition.
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h4>Payment Information</h4>
                    </div>
                    <div class="card-body">
                        <form method="POST" id="payment-form">
                            <div class="mb-3">
                                <label for="card-element" class="form-label">Credit or debit card</label>
                                <div id="card-element" class="form-control">
                                    <!-- Stripe Card Element will be inserted here -->
                                </div>
                                <div id="card-errors" class="text-danger mt-2"></div>
                            </div>
                            <button type="submit" class="btn btn-primary">
                                Pay $<?php echo number_format($rental_details['total'], 2); ?>
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h4>Rental Terms</h4>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled">
                            <li class="mb-2">
                                <i class="fas fa-check text-success"></i> 
                                Maximum rental period is 30 days
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-check text-success"></i> 
                                Deposit will be refunded upon return
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-check text-success"></i> 
                                Books must be returned in good condition
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-check text-success"></i> 
                                Late returns may incur additional charges
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script>
        var stripe = Stripe('your_stripe_public_key');
        var elements = stripe.elements();
        var card = elements.create('card');
        card.mount('#card-element');

        card.addEventListener('change', function(event) {
            var displayError = document.getElementById('card-errors');
            if (event.error) {
                displayError.textContent = event.error.message;
            } else {
                displayError.textContent = '';
            }
        });

        var form = document.getElementById('payment-form');
        form.addEventListener('submit', function(event) {
            event.preventDefault();

            stripe.createPaymentMethod({
                type: 'card',
                card: card,
            }).then(function(result) {
                if (result.error) {
                    var errorElement = document.getElementById('card-errors');
                    errorElement.textContent = result.error.message;
                } else {
                    // Add the payment method ID to the form
                    var hiddenInput = document.createElement('input');
                    hiddenInput.setAttribute('type', 'hidden');
                    hiddenInput.setAttribute('name', 'payment_method_id');
                    hiddenInput.setAttribute('value', result.paymentMethod.id);
                    form.appendChild(hiddenInput);

                    // Submit the form
                    form.submit();
                }
            });
        });
    </script>
</body>
</html> 