FROM node:20-alpine
WORKDIR /app
COPY src/package.json /app/
RUN npm install --omit=dev
COPY src/ /app/
EXPOSE 3000
CMD ["node", "server.js"]
