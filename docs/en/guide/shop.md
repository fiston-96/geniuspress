# Running your shop

The shop brings together the till, invoices, stock across several stores, purchases and accounts. It is optional: an administrator enables it under **System → Shop**. To sell on the site, read [Selling online](selling-online.md) next.

## Setting up

1. **Shop settings**: trade name, currency, taxes, note at the bottom of receipts.
2. **Stores and warehouses**: each has its own stock. Add one **register** per checkout.
3. **Products**: one by one, or by **importing a CSV file**. Enter the opening stock and the alert level.
4. **Users**: give each person a shop role.

| Role | Access |
|---|---|
| Manager | The whole shop |
| Cashier | Till, sales, customers |
| Stock keeper | Products, stock, purchases, suppliers |
| Accountant | Sales, credit notes, purchases, finance, reports |

A person can be limited to a single store.

## Options

Enable only what you need; an inactive option adds no field and no screen, and your data is kept if you turn it off.

- **Variants**: size, color, scent.
- **Batches and expiry**: the batch that expires first goes out first, with an alert before expiry.
- **Serial numbers**: warranty and after-sales service.
- **Pricing**: retail, semi-wholesale, wholesale, quantity prices.
- **Dual currency**: take payment in a second currency at the day's rate.
- **Sales commissions**.
- **Loyalty**: points and a customer card with a QR code.
- **Offline till**.

## The till

Open a session with the cash float, then sell: search, barcode reader or a tap on a product. A sale can be paid in several parts or several ways, put on hold, or made on credit for a known customer. At the end, count the cash: closing shows the difference.

A cashier cannot change prices or exceed the allowed discount: a manager approves.

### Selling without a connection

With the **Offline till** option, the till keeps selling when the Internet goes down.

- First open the till **with** a connection, in a recent browser and outside private browsing: it prepares the device and tells you when it is ready.
- During the outage, sales are kept on the device, with a provisional receipt. They are sent by themselves when the network returns, and then get their number.
- **Do not clear the browser's data** and do not switch devices while sales are waiting.
- Without a connection, you cannot create a customer or use points.
- A sale that needs a decision (discount too high, credit limit exceeded, register closed) stays on hold until a manager decides.

## Invoices, quotes and credit notes

**Shop → Sales** gathers receipts, invoices, quotes and credit notes, printed on A4 or on an 80 mm receipt, or **sent by e-mail** to the customer (a link valid for 60 days, to print or save as PDF). A validated document can no longer be changed: you cancel it, in full or in part, with a **credit note**, which can put the items back in stock. If the customer had already paid, the **overpayment** shows on the sale with a **Refund** button, usable at any time (cash taken from the open till).

## Customers and credit

A customer's page shows their purchases, payments and balance. Set a **credit limit** (manager or accountant only), collect a debt, send a reminder by e-mail, print a statement or their loyalty card. Money received with no debt against it (a payment that arrived after a cancellation, a double payment) shows as an advance: **Refund the advance** gives it back to the customer. A credit note's credit first pays the customer's other debts. With the **dual currency** option, a debt can also be paid in the second currency (for example a dollar debt paid in francs), converted at the daily rate.

## Stock and purchases

- **Purchases**: an order to the supplier, then a full or partial receipt that enters stock. If the supplier will not deliver the rest, **Close without the rest** removes its value from what you owe them.
- **Transfers** between stores, with confirmed receipt.
- **Stock counts**: count, and the differences are worked out. The shop can stay open: what is sold or received after a product was counted is added to the counted figure. A stock keeper only sees the counts of their own store.
- **Supplier returns** and **losses**.

Every movement is written to a journal that cannot be erased.

## Finance and reports

Each account (cash, bank, Mobile Money) has its journal. Record your expenses with their attachment and your transfers between accounts. Reports give profit, sales, margin, purchases (goods received, by supplier, product or category), stock value, receivables, payables, cash flow and taxes, to print or download as CSV. The **Journal** lists sensitive actions (credit notes, cancellations, forced discounts, refunds, closed tills, documents sent, stock corrected by hand, stock counts validated), filtered by action, person and period.
