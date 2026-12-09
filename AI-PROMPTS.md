# AI Tools and Prompts

The brief allows AI tools as long as they are listed with the prompts used. Every change made with their help was reviewed, tested locally and merged through a pull request.

## Tools

| Tool | Used for |
|------|----------|
| **Claude Code** (Anthropic, Claude Opus model), in VS Code | Planning each step, writing and reviewing code, running WP-CLI, builds, linting and browser tests, writing commit messages, PR descriptions and README sections |
| **ChatGPT** | Drafting the step-by-step plan document |

## Claude Code prompts

Prompts were given step by step, following the plan in `TASK-UNDERSTANDING.md`. Short replies to Claude's questions are included where they changed what was done.

| Step | Prompt |
|------|--------|
| 1–2 | "check WordPress_Practical.zip and WordPress_Practical.pdf also i created task understanding md file and start working on Step 2" |
| 1–2 | Replies to Claude's questions: "Redo via PR", "Yes, delete and recreate", "Push and open PR" |
| 2 | "Continue" |
| 2 | "add theme screenshot" |
| 3 | "start working on step 3" |
| 3 | "Merge both PRs now" |
| 4 | "merge PR 3 and start step 4" |
| 4 | "Install Node LTS via winget" |
| 5 | "merge pr 4 and start step 5" |
| 6 | "merge pr 5 and start step 6" |
| 8 | "merge pr 6 and start step 8" |
| 7 | "merge pr 7 and start step 7" |
| 7 | "Continue" |
| 7 | "yes go ahead" (reply to Claude's question about adding the nginx deny rule for the log folder to LocalWP's config) |
| 7 | "Merges: merge PR #8 and then PR #9 on GitHub. and open the uat → main PR." |
| 7 | "merge pr 10" |
| 7 | "add your prompt in AI-PROMPTS.md file" |
| Package | "Can you generate full package with sample data and sort instruction document like how to add sample data and install theme" |
| Package | "how to use this to add sample data", "how to use option 2 in live stage site" |
| Importer | "Can i add option like themeforest theme where you have option for sample data importer which includ all images, posttypes and everything.. I mean theme itsef has its sample data importer" |
| Importer | "yes go ahead" (reply to Claude's plan for Appearance → Import Demo Data) |
| Importer | "yes, wait for the other session to merge" (another Claude session was editing the same repository) |

Each "start step N" prompt pointed Claude to that step of the plan and to the matching section of the brief. Claude then:

1. proposed the approach;
2. implemented it on a `feature/*` branch;
3. tested it (WP-CLI, `curl`, headless-browser scripts, lint, build);
4. opened the pull request for review.

## ChatGPT prompts

ChatGPT was used to draft the step-by-step plan document ("University theme step by step plan"), which is not part of this repository. The exact prompts were not saved, so they are not listed here.
