SILENT:
.PHONY: help

.DEFAULT_GOAL := help

TAG:=label-print
TAG_SERVER:=label-print-server

CONTAINER:=label-print
CONTAINER_DEV:=label-print-dev

CONTAINER_SERVER:=label-print-server
CONTAINER_SERVER_DEV:=label-print-server

ADD_TAG:= -t registry.7flowers.ru/1c/label-print/label-print:latest
PULL_TAG:= registry.7flowers.ru/1c/label-print/label-print:latest
ADD_TAG_SERVER:= -t registry.7flowers.ru/1c/label-print/label-print-server:latest
PULL_TAG_SERVER:= registry.7flowers.ru/1c/label-print/label-print-server:latest
##
##All
all: build down up
##Build
build: ## Build image
		docker build -t $(TAG) $(ADD_TAG) -f docker/Dockerfile .
		docker build --build-arg USER_PWD=printserver777 -t $(TAG_SERVER) $(ADD_TAG_SERVER) -f docker/Dockerfile-print-label-server .

##Help
help: ## Display available make tasks
		@grep -E '(^[0-9a-zA-Z_-]+:.*?##.*$$)|(^##)' Makefile | awk 'BEGIN {FS = ":.*?## "}; {printf "\033[32m%-30s\033[0m %s\n", $$1, $$2}' | sed -e 's/\[32m##/[33m/'

##Commands
up: ## dev up
		docker-compose -f docker/docker-compose-dev.yml --env-file=.env up --build -d
		#docker run -d --name $(CONTAINER_SERVER) -p 631:631 -v /srv/label-print-server/cups:/etc/cups/ -v /var/run/dbus:/var/run/dbus $(ADD_TAG_SERVER)

down: down-client fix

down-server: ## down server
		docker stop $(CONTAINER_SERVER) || true && docker rm $(CONTAINER_SERVER) || true
down-client: ## dev up
		docker-compose -f docker/docker-compose-dev.yml down
#		docker stop $(CONTAINER_SERVER) || true && docker rm $(CONTAINER_SERVER) || true || sudo chown -R deploy:deploy .
fix: ## fix perm
		sudo chown -R deploy:deploy .

prod-up: ## start
		sudo mkdir -p /srv/label-print-server
		sudo chown root:root /srv/label-print-server
		sudo cp -rn ./conf/cups /srv/label-print-server
		sudo chown -R 0:0 /srv/label-print-server/cups/ \
    	&& sudo chown 0:7 /srv/label-print-server/cups/ \
    	&& sudo chown 0:7 /srv/label-print-server/cups/cupsd.conf \
    	&& sudo chown 0:7 /srv/label-print-server/cups/printers.conf \
    	&& sudo chown 0:7 /srv/label-print-server/cups/printers.conf.O \
    	&& sudo chown -R 0:7 /srv/label-print-server/cups/ppd/ \
    	&& sudo chown -R 0:7 /srv/label-print-server/cups/ssl/

		docker run -d --name=$(CONTAINER) -e HOST_SERVER=$(shell hostname) --env-file .env -e 'RUN_SCRIPTS=1' -e 'PHP_ERRORS_STDERR=1' -e 'OPcache=1' $(ADD_TAG)
		docker run -d --name $(CONTAINER_SERVER) -p 631:631 -v /srv/label-print-server/cups:/etc/cups/ -v /var/run/dbus:/var/run/dbus $(ADD_TAG_SERVER)
log: ## logs
		docker logs $(CONTAINER_DEV) -f
		#docker logs $(CONTAINER_SERVER_DEV)
pull: ## logs
		docker pull $(PULL_TAG)
prod-down: ## rm
		docker stop $(CONTAINER) && docker rm $(CONTAINER)
		docker stop $(CONTAINER_SERVER) && docker rm $(CONTAINER_SERVER)

test: ## test print on ZEBRA
		docker exec -it $(CONTAINER) bash -c 'lp -d ZEBRA examples/etiket.pdf'
shell: ## shell cmd
		docker exec -it $(CONTAINER_DEV) bash
shell-server: ## shell server
		docker exec -it $(CONTAINER_SERVER) bash
shell-dev: ## shell server
		docker exec -it label-print-dev bash

