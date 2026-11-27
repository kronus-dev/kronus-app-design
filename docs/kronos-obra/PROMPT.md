# Kickoff prompt for Claude Code

1. Create an empty folder, e.g. `C:\Users\<you>\Projects\kronos-obra`.
2. Inside it create `docs\kronos-obra\` and copy the contents of this pack there (so `docs\kronos-obra\CLAUDE.md` exists).
3. Open a terminal in `kronos-obra` and run `claude`.
4. Paste the prompt below.

---

Vamos criar de raiz a app móvel "Kronos Obra" para encarregados pedirem material para as obras. Ainda não existe projeto Laravel: esta pasta só tem o pacote em docs/kronos-obra/. Lê primeiro docs/kronos-obra/CLAUDE.md e tudo em docs/kronos-obra/docs/ (spec, data-model, design-tokens, tasks) e abre os ecrãs de referência em docs/kronos-obra/design/screens/.

Começa pela tarefa 0 e 1 do docs/kronos-obra/docs/tasks.md: verifica os pré-requisitos (PHP, Composer, Node, git) e cria o projeto Laravel com o starter kit oficial de Livewire (Livewire + Flux + Tailwind) nesta pasta, sem apagar docs/kronos-obra/. Copia o docs/kronos-obra/CLAUDE.md para a raiz como CLAUDE.md. Mostra-me o resultado e espera pela minha confirmação. Depois segue as tarefas por ordem, um commit por tarefa, com testes Pest.

Regras: UI em português de Portugal, mobile first (390 px), alvos de toque grandes (≥ 56 px, utilizadores com luvas), sem login (utilizador simulado "Ronnie"), tema escuro Kronos com cores pastel, estados só em cinzentos, amarelo, laranja e verdes.
