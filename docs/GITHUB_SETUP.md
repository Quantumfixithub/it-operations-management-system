# Publishing the repository on GitHub

Replace `YOUR-USERNAME` everywhere below.

1. On github.com → **New repository** → name `it-operations-management-system` → *Public* (GitHub Pages on free accounts needs public) → do **not** add a README/licence (they exist).
2. Unzip `itoms-github-repo-vX.zip`. In that folder:
```
git init
git add .
git status                      # confirm NO config/local.php, .env, backups or uploads are listed
git commit -m "ITOMS 1.0.0: initial release"
git branch -M main
git remote add origin https://github.com/YOUR-USERNAME/it-operations-management-system.git
git push -u origin main
```
No Git installed? Use GitHub's web *Add file → Upload files* (drag the extracted folder's contents; max 100 files per upload, repeat for sub-folders) or GitHub Desktop.
3. Edit `README.md`: replace the demo-link placeholder with `https://YOUR-USERNAME.github.io/it-operations-management-system/`, and replace `YOUR-USERNAME` in `demo/index.html`.
4. Enable the demo — see GITHUB_DEMO.md.
5. Suggested first commits/tags: `git tag v1.0.0 && git push --tags`.

## Safety checklist before pushing
- `git ls-files | grep -E "local.php|\.env$|\.sql\.gz|private_uploads/.+"` prints nothing.
- You never pasted real database or SMTP passwords into any tracked file.
- If a secret was committed, rotate it (change the DB/SMTP password) — removing it from history is not enough.
