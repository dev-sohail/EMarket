<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class PageSeeder extends Seeder
{
    public function run(): void
    {
        $pages = [
            0 => [
                'slug' => 'about-us',
                'title' => 'About Us',
                'sort_order' => 1,
                'status' => 'published',
                'meta_title' => 'About OrbitTech | Your Trusted Laptop Store in Pakistan',
                'meta_description' => 'OrbitTech is a Pakistan-based laptop store in Rawalpindi offering genuine laptops, transparent pricing, instant online quotes and nationwide delivery.',
                'content' => '<h2>About OrbitTech</h2>
<p>OrbitTech is your trusted laptop store in Pakistan. Based in Rawalpindi, we supply genuine laptops from leading brands including HP, Dell, Lenovo, Apple, ASUS, Acer, MSI and more — with transparent pricing, honest advice and nationwide delivery.</p>
<p>Whether you need a laptop for work, study, gaming or business, our team helps you choose the right machine for your budget and use case.</p>

<h2>Why Buy From OrbitTech?</h2>
<ul>
<li><strong>Genuine Products</strong> — Branded laptops sourced through authorised channels and checked before dispatch.</li>
<li><strong>Instant Online Quotes</strong> — See your price online instantly, and confirm any order with us on WhatsApp or phone before you pay.</li>
<li><strong>Transparent Pricing</strong> — Prices in PKR with delivery charges confirmed before payment. No hidden charges.</li>
<li><strong>Nationwide Delivery</strong> — We deliver across Pakistan, including Karachi, Lahore, Islamabad, Rawalpindi, Faisalabad, Multan, Peshawar, Quetta, Sialkot and Gujranwala.</li>
<li><strong>Easy Payments</strong> — Pay conveniently via EasyPaisa, JazzCash or Pakistan bank transfer after order confirmation.</li>
<li><strong>Real Support</strong> — Talk to a real person on WhatsApp or phone before and after your purchase.</li>
</ul>

<h2>Our Promise</h2>
<p>We believe buying a laptop should be simple and worry-free. That means genuine stock, clear specifications, honest pricing and support that continues after delivery — including warranty guidance and help if anything arrives damaged or defective.</p>
<p>Quality. Honesty. Confidence. That is the OrbitTech way.</p>

<h2>Contact Us</h2>
<ul>
<li>Phone / WhatsApp: +92 304 5080004</li>
<li>Email: itsorbittech@gmail.com</li>
<li>Location: Rawalpindi, Pakistan</li>
</ul>',
            ],
            1 => [
                'slug' => 'terms',
                'title' => 'Terms & Conditions',
                'sort_order' => 2,
                'status' => 'published',
                'meta_title' => 'Terms & Conditions | OrbitTech',
                'meta_description' => 'The terms that apply when you purchase laptops and accessories from OrbitTech Pakistan.',
                'content' => '<h2>1. Introduction</h2>
<p>These Terms &amp; Conditions govern all purchases made through OrbitTech ("OrbitTech", "we", "us"). By placing an order, you confirm that you have read, understood and agreed to these terms in full.</p>
<p>OrbitTech is a laptop store based in Rawalpindi, Pakistan, supplying genuine branded laptops and accessories across Pakistan.</p>

<h2>2. Product Information</h2>
<p>We aim to keep all product images, descriptions and specifications accurate. Minor variations in colour or appearance may occur between website images and the delivered item due to screen settings and manufacturer revisions.</p>
<p>Specifications are provided by the respective manufacturers. If a specification differs materially from what was confirmed at order time, contact us on WhatsApp and we will resolve the issue.</p>

<h2>3. Pricing &amp; Quotes</h2>
<ul>
<li>All prices are shown in Pakistan Rupees (PKR).</li>
<li>Prices may change without notice due to market, exchange-rate or stock changes; the price confirmed with you at order verification is final.</li>
<li>Delivery charges depend on your city and selected delivery method and are confirmed before payment.</li>
</ul>

<h2>4. Ordering &amp; Payment</h2>
<p>To place an order, add products to your cart and complete checkout on our website, or contact us on WhatsApp at +92 304 5080004.</p>
<p>We verify every order with you by phone or WhatsApp before payment. Accepted payment methods are:</p>
<ul>
<li>EasyPaisa</li>
<li>JazzCash</li>
<li>Pakistan bank transfer</li>
</ul>
<p>We do not offer Cash on Delivery (COD) and we do not accept online card payments. Orders are processed and dispatched once payment has been received and confirmed. Never share your bank login, card PIN or EasyPaisa/JazzCash account PIN with anyone — payment is made <em>by you</em> from your own account to the account details we provide.</p>
<p>OrbitTech reserves the right to decline or cancel an order where details cannot be verified or stock is unavailable. Any amount paid for a cancelled order will be refunded via the same payment method.</p>

<h2>5. Shipping &amp; Delivery</h2>
<p>We deliver within Pakistan only. Delivery times depend on the method selected at checkout:</p>
<ul>
<li><strong>Standard Delivery:</strong> approximately 3–5 working days after dispatch</li>
<li><strong>Express Delivery:</strong> approximately 1–2 working days after dispatch</li>
<li><strong>Premium Delivery:</strong> approximately 1–2 working days after dispatch, priority handling</li>
</ul>
<p>Please ensure your name, phone number and address are complete and accurate. We are not responsible for failed delivery caused by incorrect details provided at checkout.</p>

<h2>6. Returns &amp; Warranty</h2>
<p>Returns are governed by our <a href="/page/return-policy">Return Policy</a>. Manufacturer warranty applies as per the respective brand\'s warranty terms in Pakistan. OrbitTech will assist you with warranty claims for products purchased from us.</p>

<h2>7. Acceptable Use</h2>
<p>You agree not to misuse this website, attempt to interfere with its operation, or place orders with false details. Accounts or orders involved in fraud may be cancelled without notice.</p>

<h2>8. Liability</h2>
<p>To the maximum extent permitted by law, OrbitTech is not liable for indirect or consequential losses arising from courier delays, events outside our control, or misuse of products after delivery. Nothing in these terms limits your rights under applicable Pakistani law.</p>

<h2>9. Amendments</h2>
<p>OrbitTech may update these Terms &amp; Conditions at any time. The version published on this page applies to orders placed after the update.</p>

<h2>10. Contact Information</h2>
<p>For any questions about these Terms &amp; Conditions, contact us:</p>
<ul>
<li>Phone / WhatsApp: +92 304 5080004</li>
<li>Email: itsorbittech@gmail.com</li>
<li>Location: Rawalpindi, Pakistan</li>
</ul>',
            ],
            2 => [
                'slug' => 'privacy-policy',
                'title' => 'Privacy Policy',
                'sort_order' => 3,
                'status' => 'published',
                'meta_title' => 'Privacy Policy | OrbitTech',
                'meta_description' => 'How OrbitTech Pakistan collects, uses, stores and protects your personal information.',
                'content' => '<h2>1. Introduction</h2>
<p>This Privacy Policy explains how OrbitTech ("we", "us", "our"), based in Rawalpindi, Pakistan, collects, uses, stores and protects your personal information when you visit our website or place an order.</p>
<p>By using our website, you agree to the practices described in this policy.</p>

<h2>2. Information We Collect</h2>
<p><strong>Information You Provide</strong></p>
<ul>
<li>Name</li>
<li>Phone number (including WhatsApp number)</li>
<li>Email address</li>
<li>Billing and delivery address</li>
<li>Order details and messages sent to us via WhatsApp, phone, email or contact forms</li>
</ul>
<p><strong>Automatically Collected Information</strong></p>
<ul>
<li>IP address</li>
<li>Browser type and device information</li>
<li>Pages visited and basic analytics data</li>
</ul>
<p>We never ask for, store or process your card details or bank/EasyPaisa/JazzCash account passwords or PINs. Payments are made directly from your own account using details we provide at order confirmation.</p>

<h2>3. How We Use Your Information</h2>
<p>We use personal information to:</p>
<ul>
<li>Process, verify and fulfil your orders</li>
<li>Confirm payment and arrange delivery</li>
<li>Contact you about your order (call, WhatsApp, SMS or email)</li>
<li>Provide customer support and warranty assistance</li>
<li>Improve our website, products and services</li>
<li>Maintain accurate sales and tax records</li>
<li>Detect and prevent fraudulent activity</li>
</ul>
<p>We do not sell, rent or trade your personal information.</p>

<h2>4. Cookies</h2>
<p>Our website uses cookies and similar local storage to keep your cart and session working and to understand how visitors use the site. You can manage or clear cookies through your browser settings; some site features may not work correctly without them.</p>

<h2>5. Sharing Your Information</h2>
<p>We share only the information necessary with:</p>
<ul>
<li>Courier and delivery partners — name, phone number and address, to deliver your order</li>
<li>Payment verification — transaction references are matched to confirm your payment</li>
<li>Website hosting, email and analytics providers</li>
<li>Authorities where required by Pakistani law</li>
</ul>
<p>These partners may only use the information to provide their services to us.</p>

<h2>6. Data Security</h2>
<p>We protect personal information through HTTPS encrypted connections, controlled staff access to order data, and secure hosting. No online system is completely infallible, but we take reasonable measures to guard against unauthorised access, loss or misuse.</p>

<h2>7. Data Retention</h2>
<p>We retain order and customer records as long as necessary to fulfil orders, provide warranty and support services, and meet legal and accounting requirements in Pakistan. Data no longer needed is deleted or anonymised.</p>

<h2>8. Your Rights</h2>
<p>You may contact us at any time to:</p>
<ul>
<li>Access the personal data we hold about you</li>
<li>Request correction of inaccurate details</li>
<li>Request deletion of your data (subject to legal record-keeping duties)</li>
<li>Ask questions about how your data is used</li>
</ul>
<p>Contact us on WhatsApp at +92 304 5080004 or email itsorbittech@gmail.com.</p>

<h2>9. Children\'s Privacy</h2>
<p>Our website is intended for adults making purchases. We do not knowingly collect information from minors.</p>

<h2>10. Changes to This Policy</h2>
<p>We may update this Privacy Policy from time to time. Updates will be posted on this page, and continued use of the website means you accept the updated policy.</p>

<h2>11. Contact Information</h2>
<ul>
<li>Phone / WhatsApp: +92 304 5080004</li>
<li>Email: itsorbittech@gmail.com</li>
<li>Location: Rawalpindi, Pakistan</li>
</ul>',
            ],
            3 => [
                'slug' => 'delivery-info',
                'title' => 'Delivery Information',
                'sort_order' => 4,
                'status' => 'published',
                'meta_title' => 'Delivery Information | OrbitTech Pakistan',
                'meta_description' => 'Delivery options, times and charges for laptop orders across Pakistan from OrbitTech.',
                'content' => '<h2>1. Delivery Coverage</h2>
<p>OrbitTech delivers across Pakistan. Our main delivery cities include Karachi, Lahore, Islamabad, Rawalpindi, Faisalabad, Multan, Peshawar, Quetta, Sialkot and Gujranwala. We also deliver to other towns and cities — if your city is not listed at checkout, message us on WhatsApp at +92 304 5080004 and we will confirm delivery for you.</p>
<p>We currently deliver within Pakistan only.</p>

<h2>2. Delivery Methods &amp; Times</h2>
<ul>
<li><strong>Standard Delivery:</strong> approximately 3–5 working days after dispatch</li>
<li><strong>Express Delivery:</strong> approximately 1–2 working days after dispatch</li>
<li><strong>Premium Delivery:</strong> approximately 1–2 working days after dispatch, with priority processing and handling</li>
</ul>
<p>Working days are Monday to Saturday, excluding public holidays. Orders are dispatched after payment confirmation and order verification. Delivery estimates are provided by our courier partners and may vary due to weather, courier schedules or remote-area routing — we will keep you updated on WhatsApp at every step.</p>

<h2>3. Delivery Charges</h2>
<p>Delivery charges depend on your city and the delivery method you select, and are shown during checkout. The exact charge is always confirmed with you before payment — there are no surprise charges after you pay.</p>

<h2>4. Order Processing</h2>
<p>Once you place an order, our team verifies it with you by phone or WhatsApp, confirms stock and the final price (including delivery), and shares payment details for EasyPaisa, JazzCash or bank transfer. Your order is dispatched as soon as payment is confirmed.</p>

<h2>5. Receiving Your Delivery</h2>
<p>Please ensure:</p>
<ul>
<li>Your full name, mobile number and complete address are correct</li>
<li>Someone is available to receive the parcel at the delivery address</li>
<li>Your phone is reachable — couriers usually call before delivery</li>
</ul>
<p>On delivery, please check the parcel condition in front of the rider where possible. If the packaging looks damaged or tampered with, note it immediately and contact us on WhatsApp with photos — we will resolve it with the courier.</p>

<h2>6. Tracking</h2>
<p>Tracking details are shared with you on WhatsApp once your order is dispatched, so you can follow your laptop\'s journey to your doorstep.</p>

<h2>7. Delayed, Lost or Damaged Parcels</h2>
<p>If your parcel is delayed beyond the expected time, arrives damaged, or you suspect it is lost, contact us right away on WhatsApp at +92 304 5080004 or email itsorbittech@gmail.com. We will investigate with the courier and arrange a replacement or refund as appropriate under our Return Policy.</p>

<h2>8. Contact Information</h2>
<ul>
<li>Phone / WhatsApp: +92 304 5080004</li>
<li>Email: itsorbittech@gmail.com</li>
<li>Location: Rawalpindi, Pakistan</li>
</ul>',
            ],
            4 => [
                'slug' => 'return-policy',
                'title' => 'Return Policy',
                'sort_order' => 5,
                'status' => 'published',
                'meta_title' => 'Return Policy | OrbitTech Pakistan',
                'meta_description' => 'OrbitTech 30-day return policy for laptops purchased in Pakistan — defective/DOA replacement, conditions and how to request a return.',
                'content' => '<h2>1. Our Promise</h2>
<p>OrbitTech wants you to buy with confidence. If your laptop arrives damaged, defective, or different from what was confirmed at order time, we will make it right — with a replacement, repair under warranty, or a refund as appropriate.</p>

<h2>2. Return Window</h2>
<p>You may request a return within <strong>30 days</strong> of delivery if:</p>
<ul>
<li>The item arrived dead on arrival (DOA) or with a genuine hardware defect</li>
<li>The item delivered is different from the product, configuration or specifications confirmed at order time</li>
<li>The item was damaged in transit</li>
<li>You received the wrong item</li>
</ul>

<h2>3. Conditions for Returns</h2>
<p>To be eligible for return or replacement:</p>
<ul>
<li>The laptop, charger and all accessories must be returned complete, in their original packaging, with manuals and cables</li>
<li>The item must not be physically damaged due to customer misuse, liquid damage, drops, unauthorised opening or repair</li>
<li>Proof of purchase (order confirmation) must be available</li>
<li>Manufacturer warranty seals, where present, must be intact on DOA claims</li>
</ul>
<p>Change-of-mind returns for opened laptops cannot be accepted due to the nature of the product and warranty seals. If you are unsure which model to buy, message us on WhatsApp before ordering — we are happy to help you choose correctly the first time.</p>

<h2>4. How to Request a Return</h2>
<ol>
<li>Contact us on WhatsApp at +92 304 5080004 or email itsorbittech@gmail.com within 30 days of delivery.</li>
<li>Share your order details and clear photos/video of the issue and packaging.</li>
<li>We will confirm eligibility and share return instructions. Do not ship the item back until we confirm — this avoids delays and lost parcels.</li>
<li>Once received and inspected at our Rawalpindi store, we will arrange replacement, repair or refund.</li>
</ol>

<h2>5. Warranty</h2>
<p>All laptops carry the respective manufacturer\'s warranty applicable in Pakistan. OrbitTech will assist you in lodging warranty claims for defects covered by the manufacturer, and will guide you through the process at no extra charge.</p>

<h2>6. Refunds</h2>
<p>Approved refunds are issued via EasyPaisa, JazzCash or bank transfer to the customer\'s account, normally within 3–5 working days of inspection and approval. Delivery charges are non-refundable except where the return is due to our error, a wrong item, or transit damage.</p>

<h2>7. Damaged on Arrival</h2>
<p>If your parcel arrives damaged, please keep all packaging, photograph it, and contact us the same day. Transit-damage cases verified with photo evidence and courier investigation will be replaced or refunded.</p>

<h2>8. Contact Information</h2>
<ul>
<li>Phone / WhatsApp: +92 304 5080004</li>
<li>Email: itsorbittech@gmail.com</li>
<li>Location: Rawalpindi, Pakistan</li>
</ul>',
            ],
            5 => [
                'slug' => 'contact',
                'title' => 'Contact Us',
                'sort_order' => 6,
                'status' => 'published',
                'meta_title' => 'Contact OrbitTech | Laptop Store Pakistan',
                'meta_description' => 'Contact OrbitTech Pakistan by phone, WhatsApp or email for laptop prices, orders and support.',
                'content' => '<h2>Get in Touch</h2>
<p>Questions about a laptop, a price quote, your order or warranty support? Our team in Rawalpindi is ready to help.</p>

<h2>Phone &amp; WhatsApp</h2>
<p><strong>+92 304 5080004</strong></p>
<p>Fastest way to reach us — call or message on WhatsApp for instant quotes, order confirmation and delivery updates.</p>

<h2>Email</h2>
<p><strong>itsorbittech@gmail.com</strong></p>
<p>For detailed queries, quotations and documentation. We normally reply within one working day.</p>

<h2>Store Location</h2>
<p>OrbitTech, Rawalpindi, Pakistan</p>
<p>We deliver nationwide across Pakistan. Please contact us before visiting so we can confirm the stock you are interested in.</p>

<h2>Order Support</h2>
<p>For order-related help, please share your order number or the phone number used at checkout so we can assist you faster.</p>',
            ],
        ];

        foreach ($pages as $page) {
            $model = Page::updateOrCreate(
                ['slug' => $page['slug']],
                [
                    'title' => $page['title'],
                    'content' => $page['content'],
                    'status' => $page['status'],
                    'meta_title' => $page['meta_title'],
                    'meta_description' => $page['meta_description'],
                    'sort_order' => $page['sort_order'],
                ]
            );

            if (Schema::hasColumn('pages', 'is_active')) {
                $model->forceFill(['is_active' => true])->save();
            }
        }
    }
}
