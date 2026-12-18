-- A2 (modération) : motif choisi par l'administrateur quand il refuse une contribution.
ALTER TABLE contribution
  ADD COLUMN refusal_reason VARCHAR(100) NULL DEFAULT NULL AFTER status;
