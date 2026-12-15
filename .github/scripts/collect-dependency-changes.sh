#!/usr/bin/env bash
#
# Lists the dependency versions that changed on main since the oldest Dependabot
# PR merged in the last DAYS days (default 7), as Markdown. Also lists the TODOs and
# upstream issue references in our code, which an update may have resolved.
#
# In GitHub Actions, sets two step outputs: `skip` (true when there is nothing to
# review) and `changes` (the Markdown list). Needs full git history, gh and jq.
#
# Usage: [DAYS=7] [HEAD_REF=origin/main] .github/scripts/collect-dependency-changes.sh

set -euo pipefail

DAYS="${DAYS:-7}"
HEAD_REF="${HEAD_REF:-origin/main}"
REPO="${GITHUB_REPOSITORY:-$(gh repo view --json nameWithOwner --jq .nameWithOwner)}"

if ! [[ "$DAYS" =~ ^[1-9][0-9]*$ ]]; then
    echo "DAYS must be a positive whole number, got: $DAYS" >&2
    exit 1
fi

finish() {
    local skip="$1" changes="$2"

    if [[ -n "${GITHUB_OUTPUT:-}" ]]; then
        {
            echo "skip=$skip"
            echo "changes<<DEPENDENCY_CHANGES_EOF"
            echo "$changes"
            echo "DEPENDENCY_CHANGES_EOF"
        } >> "$GITHUB_OUTPUT"
    fi

    echo "skip=$skip"
    echo "$changes"
    exit 0
}

# Prints a file as it was at a given commit, or a fallback if it didn't exist.
file_at() {
    git show "$1:$2" 2>/dev/null || echo "$3"
}

# Each *_versions function prints a JSON object: { name: { version, tag, direct, url } }.

composer_versions() {
    jq -n \
        --slurpfile lock <(file_at "$1" composer.lock '{}') \
        --slurpfile manifest <(file_at "$1" composer.json '{}') '
        ($manifest[0] | (.require // {}) + (."require-dev" // {})) as $direct
        | [$lock[0] | (.packages // [])[], (."packages-dev" // [])[]
            | .name as $name
            | { key: $name, value: {
                version: (.version | ltrimstr("v")),
                tag: .version,
                direct: ($direct | has($name)),
                url: ((.source.url // "") | rtrimstr(".git"))
            } }]
        | from_entries'
}

# Only top-level packages, without the per-platform binaries (those with os or cpu).
npm_versions() {
    file_at "$1" package-lock.json '{}' | jq '
        (.packages // {}) as $packages
        | ($packages[""] // {} | (.dependencies // {}) + (.devDependencies // {})) as $direct
        | [$packages | to_entries[]
            | select(.key | test("^node_modules/(?!.*node_modules/)"))
            | select(.value.version and (.value.os or .value.cpu | not))
            | (.key | ltrimstr("node_modules/")) as $name
            | { key: $name, value: {
                version: .value.version,
                direct: ($direct | has($name)),
                url: ""
            } }]
        | from_entries'
}

actions_versions() {
    { git grep -hE '^[[:space:]]*(-[[:space:]]+)?uses:' "$1" -- .github/workflows || true; } \
        | sed -E "s/^[[:space:]]*(-[[:space:]]+)?uses:[[:space:]]*//; s/[\"']//g; s/[[:space:]].*//" \
        | jq -Rn '
            [inputs | select(startswith("./") | not) | split("@") | select(length == 2)]
            | group_by(.[0])
            | map({ key: .[0][0], value: {
                version: (map(.[1]) | unique | join(", ")),
                direct: true,
                url: "https://github.com/\(.[0][0] | split("/")[:2] | join("/"))"
            } })
            | from_entries'
}

# Prints a Markdown section of the packages whose version differs, direct ones first.
# Links to the GitHub comparison where the tags are known, as not every package has release notes.
section() {
    jq -rn --arg title "$1" --argjson old "$2" --argjson new "$3" '
        [$new | to_entries[]
            | select($old[.key] and $old[.key].version != .value.version)
            | { name: .key, old: $old[.key].version, new: .value.version, direct: .value.direct, url: (
                if .value.tag and (.value.url | startswith("https://github.com/"))
                then "\(.value.url)/compare/\($old[.key].tag)...\(.value.tag)"
                else .value.url end
            ) }]
        | sort_by((.direct | not), .name)
        | if length == 0 then empty else
            "### \($title)\n",
            (.[] | "- `\(.name)`: \(.old) → \(.new)"
                + (if .direct then "" else " (transitive)" end)
                + (if .url == "" then "" else " \(.url)" end)),
            ""
        end'
}

# Prints file:line references to TODOs and to upstream issues or pull requests.
# Without quotePath=false, git escapes the ⚡ in our Livewire file names.
upstream_references() {
    { git -c core.quotePath=false grep -nIE 'TODO|FIXME|[[:alnum:]_.-]+/[[:alnum:]_.-]+#[0-9]+|github\.com/[^/ ]+/[^/ ]+/(issues|pull)/[0-9]+' \
        "$1" -- app bootstrap config database lang resources routes tests '*.js' '*.json' ':!*-lock.json' || true; } \
        | sed -E "s/^$1:([^:]+:[0-9]+):[[:space:]]*/- \`\1\` /" \
        | cut -c1-300
}

since=$(jq -nr --argjson days "$DAYS" 'now - $days * 86400 | floor | todate')

# 100 most recently updated PRs: one merged this week was also updated this week.
merged=$(gh api "repos/$REPO/pulls?state=closed&base=main&sort=updated&direction=desc&per_page=100" \
    | jq --arg since "$since" '
        map(select(.user.login == "dependabot[bot]" and .merged_at != null and .merged_at >= $since))
        | sort_by(.merged_at)
        | map({ number, title, merge_commit_sha })')

if [[ $(jq length <<< "$merged") -eq 0 ]]; then
    finish true "No Dependabot PRs merged since $since."
fi

base=$(git rev-parse "$(jq -r '.[0].merge_commit_sha' <<< "$merged")^1")
head=$(git rev-parse "$HEAD_REF")

# One assignment per command: set -e ignores failures in nested substitutions, and a
# failure here must fail the job rather than drop an ecosystem from the list.
composer_old=$(composer_versions "$base")
composer_new=$(composer_versions "$head")
npm_old=$(npm_versions "$base")
npm_new=$(npm_versions "$head")
actions_old=$(actions_versions "$base")
actions_new=$(actions_versions "$head")

composer_changes=$(section "Composer" "$composer_old" "$composer_new")
npm_changes=$(section "npm" "$npm_old" "$npm_new")
actions_changes=$(section "GitHub Actions" "$actions_old" "$actions_new")

changes=""
for part in "$composer_changes" "$npm_changes" "$actions_changes"; do
    [[ -z "$part" ]] || changes+="${changes:+$'\n\n'}$part"
done

if [[ -z "$changes" ]]; then
    finish true "Dependabot PRs were merged since $since, but no versions changed."
fi

references=$(upstream_references "$head")

finish false "$changes

### TODOs and upstream references in our code

${references:-None.}

### Merged Dependabot PRs

$(jq -r '.[] | "- #\(.number) \(.title)"' <<< "$merged")"
