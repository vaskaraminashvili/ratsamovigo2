# Facebook posts: referral program (მოიწვიე მეგობრები)

Product: **რა წამოვიღო** (ratsamovigo.ge), a shared shopping list for families.
Source of facts: `sdlc/2026-12-07-referral-pro/plan.md`, `sdlc/2026-12-07-join-page-conversion/plan.md`, commits `c0e355c` and `c5ed645`, and the live settings page copy.
Status: drafts. Nothing is scheduled or published. Language of the posts: Georgian (English gloss under each for review).
Visuals are done: see `posts-ready-to-publish.md` and `images/`. Post 3 uses one 4-step image instead of the video.

---

## 1. What we are promoting (facts only)

| Fact | Source |
|---|---|
| Every user has a personal link: `/register?ref=CODE`, found in Settings > "მოიწვიე მეგობრები" | plan.md, profile.blade.php |
| A friend counts only after they **confirm their email**. Registering alone gives nothing | plan.md |
| Each confirmed friend = **+30 days of Pro** for the sender. Days stack on top of time already left | plan.md |
| **5 confirmed friends = Pro forever** | plan.md |
| Your own link does not count | plan.md |
| A friend who signs up through a **list invite link** also counts as a referral | commit c5ed645 |
| Existing users who join a list through an invite create no referral | commit c5ed645 |
| Pro contains: unlimited lists, unlimited members, all themes, grouping by priority, hide bought items and "again", best-price search. Free: 1 list, up to 2 members | welcome.blade.php |

**Do not claim** (not in the code or the commits): any number of users or referrals so far, any end date or deadline for the program, any money value for Pro. The landing page says payment "will be switched on soon", so Pro has no real price yet. Talk about time ("1 თვე"), not money.

## 2. Goal, audience, voice

- **Goal:** more registrations through existing users. Action: open Settings, copy the personal link, send it to one person.
- **Audience:** Georgian households that already share a shopping list (or should). The person who shops and the person who stays home. People who already use a Facebook family group or Viber chat to send "what to buy".
- **Voice:** the same as the product. Short, warm, "შენ" form, everyday words. Reuse the product's own lines (Section 7).
- **Avoid:** em dashes, "not X, but Y" contrast lines, "Agree?" style engagement bait, emoji as bullets, hype words.

## 3. Schedule (Georgia time, UTC+4)

Start date: Tuesday 8 Dec 2026. Six posts over two weeks, one theme each, so the program is explained step by step and no post repeats the last.

| # | Date and time | Theme | Format | Link placement |
|---|---|---|---|---|
| 1 | Tue 8 Dec, 20:00 | Announcement | Image (settings screenshot) | First comment |
| 2 | Thu 10 Dec, 13:00 | How it works in 3 steps | Carousel, 4 slides | First comment |
| 3 | Sat 12 Dec, 11:00 | The list invite also counts | Short video or image | First comment |
| 4 | Tue 15 Dec, 20:00 | 5 friends = Pro forever | Image (progress bar) | First comment |
| 5 | Thu 17 Dec, 13:00 | Questions and answers | Text post | In post body |
| 6 | Sun 20 Dec, 19:00 | New Year table list | Image + question | First comment |

Why these slots (hypothesis, not data): evenings 19:00 to 20:30 and a lunch slot around 13:00 are the usual Facebook peaks for a consumer audience, and Saturday late morning fits weekend shopping planning. There is no account history in this repo to confirm it. Before scheduling, pull the page's own best times (Metricool `getBestTimeToPostByNetwork` is connected) and move slots if they disagree.

Why the link goes in the first comment: posts with an external link in the body tend to get less reach on Facebook. Post the link as the first comment within a minute of publishing, and pin it. Post 5 is text only, so the link sits in the body there.

Link to use everywhere: `https://ratsamovigo.ge`. The posts teach people to take **their own** link from Settings. The brand page does not post its own `?ref=` code.

---

## 4. The posts

### Post 1. Announcement
**Tue 8 Dec 2026, 20:00** · Image · Goal: awareness

**Visual:** screenshot of the "მოიწვიე მეგობრები" section on a phone, night theme, with a test account at "დადასტურებული: 2 / 5" and the copy button visible. Crop to 4:5 (1080x1350). No added text on the image.

**Copy (Georgian):**
```
ვინ გყავს ისეთი, ვინც მაღაზიიდან ისევ სახლში რეკავს და ეკითხება, რა იყიდოს?

„რა წამოვიღო"-ში ახლა მეგობრის მოწვევაზე 1 თვე Pro გერიცხება. ყოველ მეგობარზე, რომელიც დარეგისტრირდება და ელფოსტას დაადასტურებს.

ბმულს პარამეტრებში იპოვი, განყოფილებაში „მოიწვიე მეგობრები". დააკოპირე და გაუგზავნე ჩატში.

Pro-ში არის ულიმიტო სია და წევრი, ყველა თემა, დაჯგუფება და ნაყიდის დამალვა.

ბმული პირველ კომენტარშია.
```
**English gloss:** Who do you know that still phones home from the shop to ask what to buy? In "რა წამოვიღო", every friend who registers and confirms their email now gives you 1 month of Pro. The link is in Settings under "Invite friends". Copy it and send it in a chat. Pro has unlimited lists and members, all themes, grouping and hiding bought items. Link is in the first comment.

**First comment:** `დაიწყე უფასოდ: https://ratsamovigo.ge`

---

### Post 2. How it works
**Thu 10 Dec 2026, 13:00** · Carousel, 4 slides · Goal: understanding, saves

Structure: demo walkthrough, one screen per step. Slide text is short enough to read at phone size.

| Slide | On-slide text | Visual |
|---|---|---|
| 1 | 1 თვე Pro ყოველ მეგობარზე | App logo + referral section screenshot |
| 2 | 1. პარამეტრებში დააკოპირე შენი ბმული | Screenshot of the link box and "კოპირება" button |
| 3 | 2. მეგობარი დარეგისტრირდება და ელფოსტას დაადასტურებს | Screenshot of the register page, then the confirmation email (hide any real address) |
| 4 | 3. შენ გერიცხება 30 დღე Pro. დღეები ემატება დარჩენილს | Screenshot of "Pro აქტიურია … -მდე" |

**Caption (Georgian):**
```
მეგობრის მოწვევა 3 ნაბიჯია. სლაიდებზე ნახე, სად რას დააჭერ.

მნიშვნელოვანია: მეგობარი მხოლოდ მაშინ ითვლება, როცა ელფოსტას დაადასტურებს. მარტო რეგისტრაცია საკმარისი არ არის.

თუ Pro-ს დრო შენთან ისედაც დარჩა, 30 დღე მას ემატება.
```
**English gloss:** Inviting a friend takes 3 steps; see the slides. Important: a friend counts only after confirming their email. Registering alone is not enough. If you already have Pro time left, the 30 days are added on top.

**First comment:** `ბმული: https://ratsamovigo.ge`

---

### Post 3. The list invite also counts
**Sat 12 Dec 2026, 11:00** · Short video (15 to 20 s) or one image · Goal: show that a habit people already have earns Pro

**Video outline (4:5 or 9:16, on-screen captions, works without sound):**
1. 0 to 3 s: text "ოჯახის სიის ბმული უკვე გაგიგზავნია?" over the list screen.
2. 3 to 10 s: tap share on a list, the invite link appears, paste it into a chat.
3. 10 to 17 s: the friend opens the invite page (list owner's name and a few open items) and registers.
4. 17 to 20 s: Settings progress moves from 0/5 to 1/5 after the friend confirms the email.

Record with a test account on a real phone. Confirm the email in the test flow first, then film the progress change, so nothing is faked.

**Copy (Georgian):**
```
სიის მოსაწვევი ბმული შენი მეგობრის მოწვევაცაა.

თუ ახალი ადამიანი დარეგისტრირდება შენი სიის ბმულით და ელფოსტას დაადასტურებს, ის შენს მეგობრებში ჩაგეთვლება. ცალკე ბმულის გაგზავნა საჭირო არ არის.

გაუგზავნე სია ოჯახს, მეგობარს, მეზობელს და 1 თვე Pro მიიღე.

ვინც უკვე მომხმარებელია და სიას უერთდება, მოწვევად არ ითვლება.
```
**English gloss:** A list invite link is also a friend invite. If a new person registers through your list link and confirms their email, they count as your referral. No separate link needed. Send the list to family, a friend, a neighbour and get 1 month of Pro. People who already have an account and join a list do not count.

**First comment:** `სცადე უფასოდ: https://ratsamovigo.ge`

---

### Post 4. 5 friends = Pro forever
**Tue 15 Dec 2026, 20:00** · Image · Goal: motivate people who sent one invite to send more

**Visual:** the 5-segment progress bar from the app, enlarged, with 3 of 5 filled, and the line "5 დადასტურებული მეგობარი = Pro სამუდამოდ". Use the app's own colours (filled segment = primary, empty = ink-800). 1080x1350.

**Copy (Georgian):**
```
5 დადასტურებული მეგობარი და Pro სამუდამოდ შენია.

თითო მეგობარი 30 დღეს გმატებს. პარამეტრებში ხედავ, სად ხარ: „დადასტურებული: 3 / 5".

ვის გაუგზავნი პირველს: მეუღლეს, დედას თუ მეგობარს, ვისთანაც სახლის საყიდლებს ერთად ყიდულობ?
```
**English gloss:** 5 confirmed friends and Pro is yours forever. Each friend adds 30 days. In Settings you see where you stand: "Confirmed: 3 / 5". Who gets the first one: your spouse, your mother, or the friend you shop with? (The closing question is a real one. Read the answers and reply to each.)

**First comment:** `ბმული: https://ratsamovigo.ge`

---

### Post 5. Questions and answers
**Thu 17 Dec 2026, 13:00** · Text post, no image · Goal: remove doubts, collect questions

**Copy (Georgian):**
```
კითხვები მოწვევის პროგრამაზე.

სად ვიპოვო ჩემი ბმული?
პარამეტრებში, განყოფილებაში „მოიწვიე მეგობრები". იქვე არის „კოპირების" ღილაკი.

როდის მეწერება Pro?
როცა მეგობარი ელფოსტას დაადასტურებს. მარტო რეგისტრაციაზე არაფერი ირიცხება.

დროს თუ ვკარგავ, თუ უკვე მაქვს Pro?
არა. 30 დღე დარჩენილ დროს ემატება.

შემიძლია საკუთარი ბმულით დარეგისტრირება?
არა, საკუთარი ბმული არ ითვლება.

რა ხდება 5 მეგობრის მერე?
Pro სამუდამოდ რჩება.

სხვა კითხვა გაქვს? დაწერე კომენტარში და იქვე გიპასუხებთ.

დაიწყე უფასოდ: https://ratsamovigo.ge
```
**English gloss:** Q&A. Where is my link? (Settings > Invite friends, with a copy button.) When do I get Pro? (When the friend confirms their email.) Do I lose time if I already have Pro? (No, 30 days are added.) Can I sign up with my own link? (No.) What happens after 5 friends? (Pro stays forever.) Another question? Ask in the comments.

---

### Post 6. New Year table list
**Sun 20 Dec 2026, 19:00** · Image + question · Goal: tie the program to a real seasonal need

The New Year table is one of the biggest shared shopping lists of the year, and the people who help with it are exactly the people to invite. No deadline is claimed: the program has none in the code.

**Visual:** list screen titled „ახალი წლის სუფრა" with 5 to 6 items (some marked „სასწრაფო", one taken with „ვიყიდი" by a family member). Build it in the app with a test account and screenshot it. 1080x1350.

**Copy (Georgian):**
```
ახალი წლის სუფრას ერთი ადამიანი არ ამზადებს, საყიდლებიც ერთს არ უნდა აწვეს.

გააკეთე სია „ახალი წლის სუფრა" და გაუგზავნე ბმული ოჯახს. თითოეული დაამატებს, რაც აკლია. ვინც მაღაზიაშია, ხედავს სრულ სიას და „ვიყიდი"-თი იღებს ნივთს, რომ ორმა ერთი რამ არ იყიდოს.

თუ ახალი ადამიანი ამ ბმულით დარეგისტრირდება და ელფოსტას დაადასტურებს, შენ 1 თვე Pro გერიცხება.

რა არის შენი სუფრის ის ერთი რამ, რასაც ყოველ წელს ბოლო დღეს ყიდულობ?
```
**English gloss:** A New Year table is not prepared by one person, and the shopping should not fall on one either. Make a list, send the link to the family, everyone adds what is missing. Whoever is in the shop sees the full list and takes an item with "ვიყიდი" so two people do not buy the same thing. If a new person registers through this link and confirms their email, you get 1 month of Pro. What is the one thing for your table you buy on the last day every year?

**First comment:** `სცადე უფასოდ: https://ratsamovigo.ge`

---

## 5. Comment and DM replies (ready to paste)

| Situation | Reply (Georgian) |
|---|---|
| "სად არის ბმული?" | პარამეტრებში, „მოიწვიე მეგობრები"-ში. იქ „კოპირების" ღილაკიცაა. |
| "მეგობარი დარეგისტრირდა, Pro არ მომივიდა" | ჯერ ელფოსტა უნდა დაადასტუროს. როცა დაადასტურებს, 30 დღე ავტომატურად გემატება. თუ დადასტურებულია და მაინც არ ჩანს, მოგვწერე პირადში. |
| "რა ღირს Pro?" | გადახდა ჯერ არ ჩაგვირთავს, ამიტომ ახლა დროს გაძლევთ და არა ფასს. |
| "უკვე მაქვს ანგარიში, ჩამთვლით მეგობრად?" | მეგობარს ახალი რეგისტრაცია სჭირდება. უკვე არსებული ანგარიში მოწვევად არ ითვლება. |
| Complaint or bug | მადლობა, რომ დაგვიწერე. გადაამოწმე პარამეტრებში „დადასტურებული" რიცხვი. თუ არ ემთხვევა, მოგვწერე პირადში და ვნახავთ. |

Reply to every comment within the first hour after publishing.

## 6. Checklist before publishing

- [ ] **Confirm the live site has the referral section.** The branches are merged to `main` (PR #8 and earlier), but this repo does not show whether `main` is deployed. Open Settings on the live site and check before post 1.
- [ ] Reward works end to end on the live site: register with a test link, confirm the email, see the sender's date change. Take the screenshots for posts 1, 2 and 6 from this test.
- [ ] Hide real emails and names in every screenshot.
- [ ] Post 3 video: use the real flow on a real phone.
- [ ] Facebook Page call-to-action button set to "Sign up", pointing to `https://ratsamovigo.ge`.
- [ ] The first comment is posted and pinned within 1 minute of each post.
- [ ] Each post makes only these reward claims: confirmed email, 30 days, 5 = forever.

## 7. Phrases to reuse (from the product, so the voice matches)

- „აღარ დარეკო სახლში, რომ იკითხო, რა იყიდო."
- „ვინც სახლშია, ამატებს, რაც აკლია. ვინც გარეთაა, ხედავს სიას და მაღაზიაში ნიშნავს ნაყიდს."
- „აიღე ნივთი შენზე, რომ ორმა ერთი და იგივე არ იყიდოს." (the "ვიყიდი" feature)
- „დაიწყე უფასოდ. Pro-ზე მერე გადახვალ, თუ დაგჭირდება."

## 8. What to measure

| Metric | Where | What to do with it |
|---|---|---|
| Referral sign-ups and confirmed friends | Database: `users.referred_by` and `referral_rewarded_at`, counted per week before and after 8 Dec | The real result. If confirmed friends do not rise after two weeks, the posts did not move behaviour |
| Invite funnel (opened, registered, joined, first item) | `php artisan invites:funnel` | Shows whether list invites (post 3) convert |
| Saves and shares per 1,000 impressions | Facebook Insights, per post | Compare like with like (same format, same post age). Post 2 should lead on saves, post 3 on shares |
| Comment questions | Post 5 comments | Each repeated question becomes a line in the app or a new Q&A item |

Known gap: Facebook visits cannot be separated from other visits, because the brand link has no source tag and the program counts personal codes. To estimate Facebook's effect, compare registrations in the hours after each post with the same hours on earlier days. Treat that as a hint, not proof.

## 9. Next step

Drafts only. After you approve the copy and the visuals are ready, the posts can be created as **drafts for review** in Metricool (connected in this session), at the times above. Nothing is scheduled without your go-ahead.
