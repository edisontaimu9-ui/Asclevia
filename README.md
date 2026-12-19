# Asclevia: Smarter Practice. Better Care.
Dietitian practice management SaaS. See AGENTS.md for full requirements and docs/ROADMAP.md for sub-phases.

## Termux quick start
```
pkg install git unzip
unzip asclevia-phase-1a.zip -d Asclevia && cd Asclevia   # or use your git clone
bash scripts/termux-setup.sh
```
### PostgreSQL in Termux
```
mkdir -p $PREFIX/var/lib/postgresql
initdb $PREFIX/var/lib/postgresql
pg_ctl -D $PREFIX/var/lib/postgresql start
createuser -s asclevia && createdb -O asclevia asclevia
```
Then set DB_CONNECTION=pgsql and the DB_* values in backend/.env.
