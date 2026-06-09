import os
import subprocess
import sys

from google import genai

# --- Configuration -----------------------------------------------------------

# gemini-2.5-pro is not available on the free tier (quota is 0); the Flash
# models are the free-tier option.
MODEL = "gemini-2.5-flash"
# Gemini has a large context window, but keep the diff bounded so we never blow
# up the request (or the bill) on an enormous PR.
MAX_DIFF_CHARS = 200_000

PR_NUMBER = os.environ.get("PR_NUMBER")
REPO = os.environ.get("GITHUB_REPOSITORY")


def run(cmd):
    """Run a command and return its stdout, failing loudly on error."""
    result = subprocess.run(cmd, capture_output=True, text=True)
    if result.returncode != 0:
        print(f"Command failed: {' '.join(cmd)}\n{result.stderr}", file=sys.stderr)
        sys.exit(1)
    return result.stdout


def get_diff():
    """Fetch the PR diff via the GitHub CLI."""
    diff = run(["gh", "pr", "diff", PR_NUMBER, "--repo", REPO])
    if len(diff) > MAX_DIFF_CHARS:
        diff = diff[:MAX_DIFF_CHARS] + "\n\n[diff truncated — too large to review in full]"
    return diff


def build_prompt(diff):
    return f"""You are a senior Laravel reviewer.

Review this pull request and respond in Markdown. Be concise and specific:
reference file paths and explain the impact of each issue. If the code looks
good, say so briefly instead of inventing problems.

Focus on:
- Bugs and logic errors
- Security vulnerabilities
- Performance issues, especially N+1 queries
- SOLID principles
- Laravel best practices
- Missing validation

PR Diff:

```diff
{diff}
```
"""


def review(diff):
    client = genai.Client(api_key=os.environ["GEMINI_API_KEY"])
    response = client.models.generate_content(
        model=MODEL,
        contents=build_prompt(diff),
    )
    return response.text


def post_comment(body):
    comment = f"## 🤖 Gemini Code Review\n\n{body}"
    run(["gh", "pr", "comment", PR_NUMBER, "--repo", REPO, "--body", comment])


def main():
    if not PR_NUMBER or not REPO:
        print("PR_NUMBER and GITHUB_REPOSITORY must be set.", file=sys.stderr)
        sys.exit(1)

    diff = get_diff()
    if not diff.strip():
        print("Empty diff — nothing to review.")
        return

    body = review(diff)
    post_comment(body)
    print("Review posted.")


if __name__ == "__main__":
    main()
