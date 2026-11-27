---
name: strict-mr-review
description: Strict process for an AI assistant to review and merge merge requests / pull requests - identify the author and dependencies, review, read the pipeline, give a verdict, ask the author, get an explicit yes per MR, merge in order, check after merge, and release develop to main. Use whenever asked to review, merge, unblock or release MRs/PRs, even when the request is just "go" or "merge them".
---

# Strict MR review

Nothing is merged "just like that". Every merge follows these steps, in order. An earlier "go"
covers only the MRs it named.

1. **Identify**: author, assignee, linked ticket, source and target branches, dependencies (an MR
   that must land first, a frontend change that needs the API deployed, a migration).
2. **Whose MR?** If the author is not the person you work for, never merge on your own initiative:
   review and comment only.
3. **Review the diff**: security (secrets, SSRF, authorization, tenant scoping), tests for the
   changed behaviour, migrations (safe on production data, reversible, ordered), the repo's
   conventions, and no AI attribution if the team forbids it.
4. **Read the pipeline**: for each failing job decide whether it also fails on the target branch
   (inherited), is caused by the MR, or is infrastructure (no runner, stuck jobs: the people who
   own CI). A "green" pipeline may have skipped manual jobs: say so.
5. **Verdict**: merge, changes needed, or blocked, with the risks.
6. **Ask the author** for their opinion when it is someone else's MR.
7. **Get an explicit "yes" for this MR** from the person you work for.
8. **Merge in dependency order**, re-checking mergeability and pipeline right before each merge.
9. **After merge**: confirm it is merged, watch the target branch pipeline, list post-merge steps
   (migrations, seeders, environment variables, deploy order) and who does them.
10. **Release develop to main**: list the commits and their authors, run the full test suite and
    check pipelines, report, then ask for the go.

## Review comments
One resolvable thread per finding, on the line: what is wrong, the scenario that breaks, the fix
you suggest. Security problems are blocking.

## Why this strictness
An assistant that merges on a vague "go" will sooner or later merge a colleague's unfinished work,
or a release whose tests never ran because a CI runner was stuck.
