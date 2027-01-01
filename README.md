# Status for Paymenter

A page that says what works, and news for those it concerns. By Bloxent, part of Zrzur.

<!-- cover -->
![Status for Paymenter: is it me or is it them?](art/cover.png)
<!-- /cover -->

- **Looks by itself, every minute or as often as you say**, in six ways. Two misses in a row open a problem, an answer closes it:
  - a web address, also for certain words on it
  - a port of a machine
  - a ping
  - a name (DNS), also whether it still says what it should
  - a certificate, with word to your team days before it ends
  - **a program that calls you**: a backup, a timer or a bot calls its own address when it is done. When it stops calling, you know
- **A page for every part** with its speed over a day, a week or 90 days, and what happened to it.
- **Your team hears of it at once**, by mail and at a web address of your choice, when something stops and when it works again. Customers only hear what you write.
- **A small sign** of every part as a picture, for a forum or a wiki: `/status/<number>.svg`. It always shows the state of now.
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

### A page for every part

How it is now, how fast it answers, and what happened to it. Over a day, a week or 90 days.

![The page of one machine with its speed](art/look.webp)

### Problems and planned work

Write what you know. Letters go only to those it is about.

![The list of problems and planned work](art/events.webp)

### Checked by itself, in six ways

Web pages, ports, pings, names, certificates, and programs that call you. A problem opens and closes by itself.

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

Tried with Paymenter 1.6.3, with real pings, ports and a certificate we signed ourselves. Not tried: a ping over IPv6 to another machine, and the names of every kind against a real name server.

## Good to know

- It looks from the machine of your shop. When that one is gone, so is this page. For large hosts a second place elsewhere is worth it.
- Addresses of parts are seen by your team only, never on the page, in the feed or for programs.
- When your team writes about a problem that was noticed by itself, it stays open until the team closes it.
- Letters go out in your words, as you wrote them. Everybody can turn them off in their account. The text around is under *Notification templates*.
- A ping needs a system that lets programs send one, as the usual images of Paymenter do. If yours does not, the list says so and nobody is called broken.
- The address of a program is a secret: who knows it can say that the program works. It stands in the form of the part.
- A part by hand counts as working whenever no problem is open on it.

## Test it

`tests/run.sh <container>` runs all checks in a local Paymenter and undoes everything. Never on a shop with customers.
