<article class="stack prose">
    <h1>Privacy</h1>
    <?= component('alert', ['tone' => 'warning', 'title' => 'Draft', 'text' => 'This text has not been reviewed by a lawyer. The person who runs this site must review it before opening it to the public.']) ?>

    <h2>What is stored</h2>
    <p>Your name, username, email address, and the content you add. Your password is stored only in a scrambled form that cannot be turned back into the password.</p>
    <p>The site also keeps a short history of changes to your account, such as when the password changed.</p>
    <h2>If you send a message</h2>
    <p>When you use the contact form on a portfolio, your name, email address, and message are stored here and emailed to the portfolio's owner. They stay until the owner deletes the message or the account.</p>
    <h2>What visitors can see</h2>
    <p>Nothing, until you publish. The email you log in with is never shown. Publishing opens your portfolio to anyone with its address. Each contact detail stays hidden until you turn it on.</p>
    <h2>Protection against abuse</h2>
    <p>To stop password guessing and unwanted messages, the site counts attempts for each account and internet connection. It stores a scrambled code instead of the connection's address, for about a day.</p>
    <h2>Cookies</h2>
    <p>The site uses only cookies it needs: one to keep you logged in and protect forms, one if you choose "Remember me" (30 days), and one if you choose a light or dark display (1 year). Visitors who only read a portfolio get a cookie on pages with a form. There are no advertising or tracking cookies.</p>
    <h2>Deleting your data</h2>
    <p>Deleting your account in Settings removes your account and everything in it from the site. Copies in the site's backups may remain until those backups are replaced.</p>
    <h2>Contact</h2>
    <p>Questions about your data: <?= e(contact_email()) ?></p>
</article>
