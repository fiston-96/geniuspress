# Selling online

The online shop sells the products of [your shop](shop.md), with the same stock as the till.

## Opening the shop

1. **Shop → Online sales**: tick *Open the online shop* and choose the store that ships.
2. On the page of each product to sell, tick *Visible in the online shop*; add photos and a description.
3. Set up **delivery**: one or more methods, their fees, and the amount from which it is free. **Store pickup** can be added.
4. Choose the **payment methods**.
5. Place a test order yourself.

The catalog is at `/boutique` on a French site and `/shop` on an English one. In the builder, the shop widgets place products, categories, a buy button or the cart on any page.

## Payment methods

| Method | How |
|---|---|
| On delivery or pickup | Nothing to set up |
| Bank transfer or Mobile Money | Your instructions are shown; you confirm receipt |
| Stripe, Flutterwave, Monerails | Open an account with the provider and paste its keys |
| CinetPay | Goes through GeniusPress, without a key, once your application is accepted |

Start with the test keys: no real money moves. A payment is never taken on trust: GeniusPress asks the provider for its status.

**One currency per account.** Some Mobile Money providers only accept the currency of the account's country: the Congolese franc for the DRC, the CFA franc for Côte d'Ivoire or Cameroon, for example. Your prices can stay in dollars: enable the **Dual currency** option and set the rate; the customer pays the equivalent.

## Favorites and comparison

Two checkboxes under **Online sales**. Visitors keep products with a heart and compare up to four, without creating an account. Their lists stay in their browser.

## Promo codes

**Online sales → Promo codes → New promo code.**

- Benefit: percentage, fixed amount or free delivery.
- Conditions: minimum cart amount, product category, start and end dates.
- Limits: number of uses in total and per customer. The customer is recognized by e-mail or phone; a cancelled order does not count.

The customer enters the code in their cart. Past orders keep their discount if you delete the code.

## Handling orders

A new order appears under **Online orders** and in the bell. Confirming it creates the invoice, takes the items out of stock and tells the customer; cancelling it afterwards creates a credit note and puts them back. At each step, the customer receives an e-mail and can follow the order through a personal link.

No online payment is lost:
- an order to be paid online that is still unpaid after the **payment deadline** (48 hours by default, under **Online sales**) is cancelled and its stock released;
- a payment that arrives after a cancellation, twice, or on an old payment page is recorded as credit for the customer, and you are told so you can refund it from their record;
- if the last item was sold at the till while the customer was paying, the money is kept and you are told: restock then confirm, or cancel and refund;
- an order paid from its invoice becomes "paid": the customer can no longer pay it a second time online. Cash received for an order counts in your open till.
