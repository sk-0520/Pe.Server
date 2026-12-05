#!/bin/bash

function get_git_branch() {
  git branch 2>/dev/null | sed -e '/^[^*]/d' -e 's/* \(.*\)/ (\1)/'
}

PS1="\[\e[32m\]\u\e[0m\]:\e[34m\]\w\[\e[33m\]\$(get_git_branch)\[\e[0m\]\$ "

alias ll='ls -lh --color=auto'
alias code='/app/dev/code.sh --ignore-pplint'
alias test='/app/dev/test.sh --mode uit --ignore-namespace --ignore-coverage phpunit:exclude-group slow'
