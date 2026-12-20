import { useState } from "react";
import { z } from "zod";

const sessionAccountSchema = z.object({
	userId: z.string(),
	loginId: z.string(),
	name: z.string(),
	level: z.enum(["", "user", "setup", "administrator"]),
	state: z.enum(["", "enabled", "disabled", "locked"]),
});

export type SessionAccount = Readonly<z.infer<typeof sessionAccountSchema>>;

function readSessionAccount(): SessionAccount | null {
	const element = document.getElementById("app-account");
	if (element === null) {
		return null;
	}
	if (
		!(element instanceof HTMLMetaElement) ||
		!element.hasAttribute("content")
	) {
		throw new Error("Invalid app-account meta element");
	}

	return sessionAccountSchema.parse(JSON.parse(element.content));
}

export function useSessionAccount(): SessionAccount | null {
	const [account] = useState(readSessionAccount);
	return account;
}
