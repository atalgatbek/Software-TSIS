# T8. Reflection

> Written from the owner's own answers (2026-11-28) with the help of the AI assistant.
> Word count of the main text: about 590 (limit 400–600).

## From the first prompt to the launch

My first prompt was not a technical specification. It was a set of photos of the
assignment slides and the sentence "make the task, I will write 'do it'". If the AI coding
assistant had started coding right away, I would have received a nice website with
invented achievements and no evidence. Instead, the work started with documents:
requirements with IDs and acceptance criteria, a content inventory where every fact comes
from my own answers, and a design with a sitemap, wireframes and UML. Only after that did
the assistant generate the first usable version (tag `v0.1-first-output`).

Between the first version and the launch, the biggest changes were in quality, not in the
look of the site. An independent AI reviewer found real security problems: 30 parallel
login requests could check 21 passwords instead of 5, and MySQL treated "révièwer" and
"reviewer" as the same user. Accessibility details were fixed too. The assistant also found
and documented its own mistakes, for example a test script that deleted unfinished work
and a CSS bug that removed the space above every heading.

## What was the hardest

For me, the hardest part was the database and understanding how InfinityFree works.
After I created the hosting account, the site did not open at all: my computer still had
an old address for the domain, so I had to clear the DNS cache and change the DNS server.
Then `setup.php` could not connect to the database, because I had copied the example name
`if0_…_XXX` from the panel instead of the real database name. These problems taught me how
hosting, DNS and database settings are connected, which I did not know before.

## What the AI did well and where it was wrong

The AI did almost everything very well. It wrote the code, the tests and the documents,
and it guided me step by step through the deployment, which I could not have done so fast
alone. But it also made mistakes, mostly in Kazakh: it spelled my own name wrongly
("Әбілқайыр" instead of "Әбілхайыр"), because it guessed the spelling from the Latin
form. Only a person who knows the facts can catch this kind of error.

## What I verified myself

I checked the spelling of all words and personal data in Kazakh, Russian and English,
and I corrected my name. I tested the live site myself: every page, the language switch,
the light and dark theme, the contact form with errors and with a real message, the
login for both roles, the private area, the 403 error for the configuration file, and the
mobile version on my phone. The automated part (25 unit tests and 39 browser tests on
SQLite and MySQL) was run by the assistant, and I saw the results.

## Remaining limitations

- Free hosting: no e-mail notifications, possible outages, and new domains can take time
  to work everywhere.
- The login has no two-factor authentication, and per-IP limits may be coarse behind the
  host's proxy.
- Automated browser tests run only in Chromium.
- The private-area texts are a file on the server, so they must be updated and backed up
  by hand.

## Next improvement

I would like to improve the functionality and the design of the site: add new projects
as I finish them, a page to edit the private content in the browser, and a more personal
visual design.

## What I learned

Vibe coding is fast, but speed is useful only when it is controlled by requirements,
tests, review and my own checks. The AI wrote most of the code, but I am responsible for
every claim on the site, so I must understand the architecture, the security choices and
the limitations myself.
