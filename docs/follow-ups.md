# Follow-ups

Things we know are wrong or incomplete, kept here so they are not forgotten
when they start to matter. Each one says what to do and what has to be true
before it matters.

## Deleting a member should not destroy other people's writing

**Now:** deleting an account removes everything on that member's threads,
including answers and comments written by other members there, and their own
answers elsewhere. That is the right behaviour while the only accounts are
ours.

**Before the first real member asks to leave:** anonymise instead. Keep the
questions and answers, drop the name and profile, and show the thread as
written by a removed member, the way Stack Overflow does. The member's own
account rows go; the discussion stays, because other people put work into it.

**Why it matters:** a member deleting their account should not silently erase
what other people contributed, and a thread that answers a common question
should not disappear from search because its asker left.

**Where:** `app/Http/Controllers/AccountController.php`, the `destroy` method,
and the confirm text in `lang/ar/site.php` under `account.delete_lead`, which
has to describe whatever the behaviour becomes.
