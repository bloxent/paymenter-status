# Status for Paymenter

A page that says what works, and news for those it concerns. By Bloxent, part of Zrzur.

<!-- cover -->
![Status for Paymenter: is it me or is it them?](art/cover.png)
<!-- /cover -->

- **Looks by itself, every minute**: at web addresses (also for certain words) and at ports of machines, all at the same time. Two misses in a row open a problem, an answer closes it.
- **The last 90 days** of every part, and in percent, never rounded up.
- **Problems and planned work** in your words, one line after the other. Planned work starts and ends by the clock and does not count as a failure.
- **Whom does it concern?** Say which products need a part. People with one of them see it at the top of their dashboard and of that service, and *Send letters* writes to them only.
- **A closed sign for your shop**: no orders, or everything closed, for as long as the work goes on. Your team gets in, payments arrive, and bills can always be paid.
- `/status.json` for programs and `/status.xml` to follow as a feed.
- Seven languages, and it looks like your theme. With Bloxent Roost it takes every design.

<!-- pictures -->
## In pictures

### Is it me or is it them?

What works, what does not, and since when. People see which of their own servers it is about.

![The status page of a shop](art/page.webp)

### Problems and planned work

Write what you know. Letters go only to those it is about.

![The list of problems and planned work](art/events.webp)

### Checked by itself

Each part is asked every few minutes. A problem opens and closes by itself.

![The list of parts](art/parts.webp)

### In Arabic and on a phone

<img src="art/arabic.webp" width="66%" alt="The same page in Arabic, from right to left"> <img src="art/phone.webp" width="26%" alt="The same page on a phone">

<!-- /pictures -->

## Put it in

<!-- way -->
The short way is one press on our page [Bloxent](https://github.com/bloxent/paymenter-bloxent), or `blx shop install status` on the command line. By hand:
<!-- /way -->

1. Upload the file under *Extensions*, or unpack it into `extensions/Others/BloxentStatus`, and turn on **Status**.
2. Under *Status*, *Parts*, add your panel and your machines. For a machine of Pterodactyl take the port of Wings, mostly 8080.
3. The scheduler of Paymenter has to run every minute, as its own guide says. When nobody looked for 10 minutes the page says "Not known", never "Works".

Tried with Paymenter 1.6.3.

## Good to know

- It looks from the machine of your shop. When that one is gone, so is this page. For large hosts a second place elsewhere is worth it.
- Addresses of parts are seen by your team only, never on the page, in the feed or for programs.
- When your team writes about a problem that was noticed by itself, it stays open until the team closes it.
- Letters go out in your words, as you wrote them. Everybody can turn them off in their account. The text around is under *Notification templates*.
- A part by hand counts as working whenever no problem is open on it.

## Test it

`tests/run.sh <container>` runs all checks in a local Paymenter and undoes everything. Never on a shop with customers.
