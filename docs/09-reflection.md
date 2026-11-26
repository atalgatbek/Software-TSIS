# T8. Reflection (400–600 words)

> **DRAFT prepared with the AI assistant from the project facts. The owner must rewrite it
> in their own words and add their own experience (deployment, user test, translation review)
> before submission.** Word count of the draft: about 570 — keep the final text under 600 words.

## From the first prompt to the launch

My first prompt was not a technical specification. It was a set of photos of the
assignment slides and the sentence "make the task, I will write 'do it'". If I had let
the AI coding assistant start coding right away, I would have received a nice-looking
website with invented achievements, a fake login and no evidence. Instead, the work
started with documents: requirements with IDs and acceptance criteria, a content inventory
where every fact has a source, and a design with a sitemap, wireframes and UML. Only after
that did the assistant generate the first usable version (tag `v0.1-first-output`).

The biggest change between the first output and the release is not the look of the site,
but its quality. The first version already had three languages, a contact form and a real
login. Then the tests, the independent agentic review and my own checks changed a lot:
the login rate limit was rewritten because 30 parallel requests could check 21 passwords
instead of 5; usernames were restricted because MySQL treats "révièwer" and "reviewer" as
the same name; the keyboard order of the header, the focus ring and the e-mail hint were
fixed for accessibility; and the privacy statement was extended because the site stores
hashed IP addresses.

## What I verified

I did not accept AI output just because it looked correct. Every important review finding
was reproduced before and after the fix: the race condition with a parallel script, the
collation problem on a real MariaDB server, the focus ring with screenshots. One reviewer
suggestion (an `ascii_bin` column) turned out to create a new error, so I corrected it.
When all 37 browser tests passed on the first run, we used mutation testing to prove that
the tests can actually fail. I also saw that AI tools can make serious mistakes: our own
mutation script reverted uncommitted work, and we found it only because we checked
`git status`. The final state is 25 unit tests and 38 browser tests passing on SQLite and
MySQL, with 0 serious accessibility violations.

Personally, I checked the facts about me, the Kazakh and Russian texts, and the deployed
site on my phone. *(Owner: describe what you corrected in the translations and what the
person in your user test noticed.)*

## Remaining limitations

- Free hosting: no e-mail notifications, possible outages, a browser check page for bots.
- The per-IP login limit may be coarse if the host uses a proxy; there is no two-factor login.
- Automated browser tests run only in Chromium; Firefox and Safari were checked by hand.
- The private-area texts are a file on the server, so they must be backed up manually.
- Kazakh texts were drafted by AI and depend on my review.

## Next improvement

The next step is a small admin page for editing the private content instead of uploading a
PHP file, plus e-mail notifications for new messages if I move to a host that supports
sending mail. I would also add more projects as I complete them, and a fourth language
(Turkish) once the content is stable.

## What I learned

Vibe coding is fast, but speed is only useful when it is controlled by requirements, tests
and review. The AI wrote most of the code, but I am responsible for every claim and every
line, so I must be able to explain the architecture, the security choices and the
limitations myself.
