<article class="stack prose">
    <h1>Terms</h1>
    <?= component('alert', ['tone' => 'warning', 'title' => 'Draft', 'text' => 'This text has not been reviewed by a lawyer. The person who runs this site must review it before opening it to the public.']) ?>

    <h2>Your account</h2>
    <p>Give a real email address that belongs to you, and keep your password to yourself. You are responsible for what happens through your account.</p>
    <h2>Your content</h2>
    <p>What you add stays yours. You allow this site to store it and to show the parts you publish. Only add work, images, and text that you have the right to share.</p>
    <h2>What is not allowed</h2>
    <p>Do not publish anything illegal, pretend to be someone else, harass people, share their private details, or try to break the site or reach other accounts.</p>
    <h2>If the rules are broken</h2>
    <p>The person who runs this site may take down content or an account that breaks these terms or the law.</p>
    <h2>Leaving</h2>
    <p>You can delete your account at any time in Settings. This removes the account and everything in it, and cannot be undone.</p>
    <h2>No guarantee</h2>
    <p>The site is offered as it is. It may be unavailable at times, so keep your own copy of anything important.</p>
    <h2>Contact</h2>
    <p>Questions and reports: <?= e(contact_email()) ?></p>
</article>
