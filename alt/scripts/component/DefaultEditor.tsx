import Editor, { type EditorProps, loader } from "@monaco-editor/react";
import { Box } from "@mui/material";
import type { OverwriteCSSProperties } from "@mui/system/styleFunctionSx";
import type { Property } from "csstype";
import type { JSX } from "react/jsx-runtime";

loader.config({
	paths: { vs: "https://cdn.jsdelivr.net/npm/monaco-editor@0.54.0/min/vs" },
});

export interface DefaultEditorProps extends EditorProps {
	border?: OverwriteCSSProperties["border"];
	borderColor?: Property.BorderColor | undefined;
}

export function DefaultEditor(props: DefaultEditorProps): JSX.Element {
	const { height, options, ...editorProps } = props;

	return (
		<Box
			sx={{
				border: props.border ?? 1,
				borderColor: props.borderColor ?? "divider",
			}}
		>
			<Editor
				loading="エディターを読み込み中..."
				{...editorProps}
				height={height}
				options={{
					ariaLabel: "input",
					automaticLayout: true,
					scrollBeyondLastLine: false,
					tabSize: 4,
					wordWrap: "off",
					...options,
				}}
			/>
		</Box>
	);
}
