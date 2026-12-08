# Occasions calendar (Phase 0)

Status: draft for the owner to confirm. Dates and traditions below are candidates, not facts: nothing is published until the owner confirms the date, the name and the dish list.
Today: 2026-12-08. Rule: publish an occasion's page about 4 weeks before the day (shorter for the first ones).

How to read "Dishes": **have** means the recipe is already in the catalog (id and title from the 740 imported recipes). **write** means we must author it in our own wording (ingredients plus a short intro; no copied method text). **research** means the dish list itself must be decided first.

| # | Occasion | Date | Publish by | Dishes | Status |
|---|---|---|---|---|---|
| 1 | Bean day (ბარბარობა): lobiani and lobio | 17 Dec | 8 Dec (now) | have: ლობიანი (added from kulinaria.ge, the main dish), 729 აჭარული ლობიანი, 728 ლობიო ატრიით, 721 წითელი ლობიო ტომატით, 736 ლობიოს ღვეზელი, 671 ლობიოსა და სიმინდის სალათა | Loaded in `database/data/occasions/barbaroba.json`. Intro and meta description written (six dishes). Needs: owner confirms the date and name. |
| 2 | New Year, Georgian table | 31 Dec / 1 Jan | 20 Dec | have: 189 სალათი „ოლივიე“, 224 აწეწილი ნიგვზიანი ბადრიჯანი, 710 კომბოსტოს ფხალი, 693 ჭარხლის ფოთლის ფხალი, 7 იმერული ნიგვზის აჯიკა, 184 შემწვარი წიწაკის სალათი ნიგვზითა და ბროწეულით, 441 ინდაურის გულმკერდი შამპინიონებით. write: გოზინაყი, ჩურჩხელა, საცივი (none of them is in the catalog). | Needs: owner picks the final 6 to 8, we write the 3 missing, intro and meta. |
| 3 | New Year in other countries (England first) | 31 Dec / 1 Jan | 22 Dec | research: which dishes, which countries (owner suggested England). | Needs the owner's list of countries, then research and original recipes. Authored dishes go in as `source = ratsamovigo`. |
| 4 | Orthodox Christmas | 7 Jan | 10 Dec | research | Candidate, owner to confirm it belongs. |
| 5 | Old New Year | 14 Jan | 17 Dec | research | Candidate. |
| 6 | Other Georgian days the owner wants (Easter is movable; its date is set each year in `starts_on`) | various | 4 weeks before | research | Owner to list the days. |

## Per occasion checklist

1. Owner confirms date, name and tradition.
2. Pick dishes from the catalog (`php artisan recipes:publish --search=<word>` lists matches) and note any that must be written.
3. Write the intro and meta description in our own words, and the missing recipes.
4. Add the JSON file under `database/data/occasions/`, run `php artisan occasions:import`.
5. Publish the dishes (`php artisan recipes:publish <id>`) and then the occasion (`php artisan occasions:publish <slug>`). The command refuses an occasion with no dishes or no intro.

## Questions for the owner

- Is 17 Dec the right date and "ბარბაროба" the right name for the page?
- Which Georgian New Year dishes must be on the page, and which other countries come after England?
- Which other days (Orthodox Christmas, Old New Year, Easter, others) are worth a page this winter?
