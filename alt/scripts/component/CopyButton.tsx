import ContentCopyIcon from "@mui/icons-material/ContentCopy";
import { Button, Tooltip } from "@mui/material";
import { type ReactNode, useEffect, useState } from "react";
import type { JSX } from "react/jsx-runtime";

export interface CopyButtonProps {
	readonly content: string | (() => string);
	readonly withoutIcon?: boolean;
	readonly children?: ReactNode;
}

async function copy(content: CopyButtonProps["content"]): Promise<void> {
	const text = typeof content === "function" ? content() : content;

	return navigator.clipboard.writeText(text);
}

export function CopyButton(props: CopyButtonProps): JSX.Element {
	const { content, withoutIcon, children } = props;

	const [message, setMessage] = useState<{ text: string } | undefined>(undefined);

	useEffect(() => {
		if (message === undefined) {
			return;
		}
		const timer = window.setTimeout(() => setMessage(undefined), 2000);
		return () => window.clearTimeout(timer);
	}, [message]);

	const handleClick = async () => {
		try {
			await copy(content);
			setMessage({ text: "コピーしました" });
		} catch (error: unknown) {
			console.error(error);
			setMessage({ text: "コピーに失敗しました" });
		}
	};

	return (
		<Tooltip open={message !== undefined} title={message?.text ?? ""} arrow>
			<Button
				type="button"
				aria-label="コピー"
				sx={{ gap: 1 }}
				onClick={handleClick}
			>
				{!withoutIcon && <ContentCopyIcon />}
				{children}
			</Button>
		</Tooltip>
	);
}
