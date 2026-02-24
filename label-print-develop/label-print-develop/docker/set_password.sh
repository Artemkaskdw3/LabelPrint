#!/bin/bash
set +x
echo "print:${USER_PWD}" | chpasswd
exit 0